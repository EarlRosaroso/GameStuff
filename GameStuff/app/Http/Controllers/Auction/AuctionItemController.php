<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use App\Models\AuctionItem;
use App\Models\AuctionBid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AuctionItemController extends Controller
{
    /**
     * Store a newly listed auction item in DB and trigger bot action
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        if ($user->trade_disabled) {
            return response()->json([
                'success' => false,
                'message' => 'You are trade banned and cannot create auctions.',
            ], 403);
        }

        if (!$user->steam_id) {
            return response()->json([
                'success' => false,
                'message' => 'You must link your Steam account before creating auctions.',
            ], 403);
        }

        $validated = $request->validate([
            // 253: cancelling adds '_c' to these ids, and the columns hold 255
            'steam_asset_id' => 'required|string|max:253',
            'classid'        => 'required|string|max:253',
            'instanceid'     => 'required|string|max:253',
            'name'           => 'required|string|max:255',
            'icon_url'       => 'required|string|max:1000',
            'appid'          => 'required|integer|in:730,570',
            'contextid'      => 'required|string|max:255',
            'rarity'         => 'nullable|string|max:255',
            'tags'           => 'nullable|string|max:10000',
            'lore'           => 'nullable|string|max:10000',
            'starting_bid'   => 'required|integer|min:1',
            'buyout_price'   => 'nullable|integer|min:1|gt:starting_bid',
            'reserve_price'  => 'nullable|integer|min:1|gt:starting_bid',
            'end_time'       => [
                'required',
                'date',
                'after:now',
                function($attribute, $value, $fail) {
                    $minEndTime = now()->addHour(); // minimum 1 hour from now
                    if (strtotime($value) < $minEndTime->timestamp) {
                        $fail('The auction end time must be at least 1 hour from now.');
                    }
                }
            ],
        ], [
            'buyout_price.gt' => 'The buyout price must be greater than the starting bid.',
            'reserve_price.gt' => 'The reserve price must be greater than the starting bid.',
        ]);

        $item = $this->createListing(AuctionItem::class, [
            'user_id'        => $user->id,
            'steam_asset_id' => $validated['steam_asset_id'],
            'classid'        => $validated['classid'],
            'instanceid'     => $validated['instanceid'],
            'name'           => $validated['name'],
            'icon_url'       => $validated['icon_url'],
            'appid'          => $validated['appid'],
            'contextid'      => $validated['contextid'],
            'rarity'         => $request->rarity,
            'tags'           => $request->tags,
            'lore'           => $request->lore,
            'starting_bid'   => $validated['starting_bid'],
            'current_bid'    => $validated['starting_bid'],
            'buyout_price'   => $validated['buyout_price'] ?? null,
            'reserve_price'  => $validated['reserve_price'] ?? null,
            'end_time'       => $validated['end_time'],
            'bot_status'     => 'pending',
            'listing_status' => false,
            'processing'     => 0,
            'type'           => 'auction',
        ]);

        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'This item is already listed.',
            ], 409);
        }

        $tradeResponse = $this->sendTradeOffer($item, $user->steam_id);

        return response()->json([
            'success' => true,
            'item'    => $item,
            'trade'   => $tradeResponse,
        ]);
    }

    /**
     * Send trade offer to Node.js bot
     */
    protected function sendTradeOffer(AuctionItem $item, string $steamId)
    {
        try {
            return $this->requestOffer('http://localhost:3002', [
                'steam_id'   => $steamId,
                'asset_id'   => $item->steam_asset_id,
                'context_id' => $item->contextid,
                'appid'      => $item->appid,
                'type'       => 'deposit',   // auction type
                'db_id'      => $item->id,   // DB anchor
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Failed to contact bot for auction trade offer', [
                'item_id' => $item->id,
                'error'   => $e->getMessage(),
            ]);
            $this->cancelUnsentListing($item);
            return ['success' => false, 'error' => 'Bot unreachable'];
        }
    }

   /**
     * Show auction item with proper ended auction handling - UPDATED
     */
    public function showAuctionItem($appid, $classid, $instanceid, $assetid)
    {
        $item = AuctionItem::where('appid', $appid)
            ->where('classid', $classid)
            ->where('instanceid', $instanceid)
            ->where('steam_asset_id', $assetid)
            ->with(['user', 'highestBidder'])
            ->first();

        // ✅ ALLOW VIEWING ENDED AUCTIONS - Only redirect if item doesn't exist
        if (!$item) {
            return redirect()->route('user.dashboard')
                ->with('error', 'That auction no longer exists.');
        }

        $games = [
            730 => 'Counter-Strike 2',
            570 => 'Dota 2',
        ];

        // Fetch bids with bidder info
        $bids = $item->bids()->with('user')->orderBy('created_at', 'asc')->get();

        return view('user.view-auction', [
            'item'     => $item,
            'gameName' => $games[$item->appid] ?? 'Unknown game',
            'imgUrl'   => $item->icon_url ?? $item->full_icon_url ?? '',
            'message'  => null,
            'bids'     => $bids,
        ]);
    }

    /**
     * Show auction by ID with proper ended auction handling - UPDATED
     */
    public function showAuctionReceiveById($id)
    {
        $item = AuctionItem::with(['user', 'highestBidder'])->findOrFail($id);

        // ✅ ALLOW VIEWING ENDED AUCTIONS - Only check if item exists
        // No redirect for ended auctions

        $games = [
            730 => 'Counter-Strike 2',
            570 => 'Dota 2',
        ];

        $bids = $item->bids()->with('user')->orderBy('created_at', 'asc')->get();

        return view('user.auction-receive', [
            'item'     => $item,
            'gameName' => $games[$item->appid] ?? 'Unknown game',
            'imgUrl'   => $item->icon_url ?? $item->full_icon_url ?? '',
            'bids'     => $bids,
        ]);
    }

    /**
     * Show auction by ID - UPDATED
     */
    public function showAuctionById($id)
    {
        $item = AuctionItem::with(['user', 'highestBidder'])->findOrFail($id);

        // ✅ ALLOW VIEWING ENDED AUCTIONS - Only check if item exists
        // No redirect for ended auctions

        $games = [
            730 => 'Counter-Strike 2',
            570 => 'Dota 2',
        ];

        // Fetch bids with bidder info
        $bids = $item->bids()->with('user')->orderBy('created_at', 'asc')->get();

        return view('user.view-auction', [
            'item'     => $item,
            'gameName' => $games[$item->appid] ?? 'Unknown game',
            'imgUrl'   => $item->icon_url ?? $item->full_icon_url ?? '',
            'message'  => null,
            'bids'     => $bids,
        ]);
    }

    /**
     * End auction and declare winner
     */
    public function endAuction($id)
    {
        $auction = AuctionItem::with(['highestBidder', 'user'])->findOrFail($id);
        
        $auction->closeAuction();

        return response()->json([
            'success' => true,
            'message' => 'Auction ended successfully',
            'winner_message' => $auction->winner_message,
            'auction' => $auction
        ]);
    }

    /**
     * Get leaderboard for auction
     */
    public function getLeaderboard($id)
    {
        $auction = AuctionItem::findOrFail($id);
        
        // Get top bidders with their highest bids
        $leaderboard = AuctionBid::where('auction_item_id', $id)
            ->select('user_id', DB::raw('MAX(amount) as highest_bid'))
            ->with('user:id,username') // Ensure user relationship exists
            ->groupBy('user_id')
            ->orderBy('highest_bid', 'DESC')
            ->limit(10)
            ->get()
            ->map(function($bid) {
                return [
                    'username' => $bid->user->username ?? 'Unknown user',
                    'bid' => (int)$bid->highest_bid
                ];
            });

        return response()->json($leaderboard);
    }
}