<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use App\Models\AuctionItem;
use App\Models\AuctionBid;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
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
                'message' => 'You are trade-banned and cannot create auctions.',
            ], 403);
        }

        $validated = $request->validate([
            'steam_asset_id' => 'required|string',
            'classid'        => 'required|string',
            'instanceid'     => 'required|string',
            'name'           => 'required|string|max:255',
            'icon_url'       => 'required|string',
            'appid'          => 'required|integer',
            'contextid'      => 'required|string',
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
                        $fail('Auction End Time must be at least 1 hour from now.');
                    }
                }
            ],
        ], [
            'buyout_price.gt' => 'Buyout Price must be greater than Starting Bid.',
            'reserve_price.gt' => 'Reserve Price must be greater than Starting Bid.',
        ]);

        $item = AuctionItem::create([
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
            'listing_status' => $request->listing_status ?? false,
            'processing'     => 0,
            'type'           => 'auction',
        ]);

        $tradeResponse = $this->sendTradeOffer($item, $request->steam_id);

        return response()->json([
            'success' => true,
            'item'    => $item,
            'trade'   => $tradeResponse,
        ]);
    }

    /**
     * Get all auction items with pending bot_status
     */
    public function pendingItems()
    {
        $items = AuctionItem::where('bot_status', 'pending')->get();
        return response()->json($items);
    }

    /**
     * Send trade offer to Node.js bot
     */
    protected function sendTradeOffer(AuctionItem $item, string $steamId)
    {
        try {
            $response = Http::post('http://localhost:3002/send-offer', [
                'steam_id'   => $steamId,
                'asset_id'   => $item->steam_asset_id,
                'context_id' => $item->contextid,
                'appid'      => $item->appid,
                'type'       => 'deposit',   // auction type
                'db_id'      => $item->id,   // DB anchor
            ]);

            return $response->json();
        } catch (\Exception $e) {
            Log::error('❌ Failed to contact bot for auction trade offer', [
                'item_id' => $item->id,
                'error'   => $e->getMessage(),
            ]);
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
            730  => 'Counter-Strike: Global Offensive',
            570  => 'Dota 2',
            7300 => 'Counter-Strike 2',
        ];

        // Fetch bids with bidder info
        $bids = $item->bids()->with('user')->orderBy('created_at', 'asc')->get();

        return view('user.view-auction', [
            'item'     => $item,
            'gameName' => $games[$item->appid] ?? 'Unknown Game',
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
            730  => 'Counter-Strike: Global Offensive',
            570  => 'Dota 2',
            7300 => 'Counter-Strike 2',
        ];

        $bids = $item->bids()->with('user')->orderBy('created_at', 'asc')->get();

        return view('user.auction-receive', [
            'item'     => $item,
            'gameName' => $games[$item->appid] ?? 'Unknown Game',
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
            730  => 'Counter-Strike: Global Offensive',
            570  => 'Dota 2',
            7300 => 'Counter-Strike 2',
        ];

        // Fetch bids with bidder info
        $bids = $item->bids()->with('user')->orderBy('created_at', 'asc')->get();

        return view('user.view-auction', [
            'item'     => $item,
            'gameName' => $games[$item->appid] ?? 'Unknown Game',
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
        
        // Update auction status to ended
        $auction->update(['listing_status' => 0]);
        
        $winnerMessage = null;
        
        // Broadcast winner announcement if there's a highest bidder
        if ($auction->highest_bidder_id) {
            $winner = $auction->highestBidder;
            $seller = $auction->user;
            $winnerMessage = "Congratulations to <strong>{$winner->username}</strong> who won this item with a bid of " . 
                           number_format($auction->current_bid) . " GSCoins!";
            
            // Create notification for the WINNER
            Notification::create([
                'user_id' => $winner->id,
                'type' => 'auction_won',
                'data' => [
                    'seller' => $seller->username,
                    'seller_id' => $seller->id,
                    'amount' => $auction->current_bid,
                    'item' => $auction->name,
                    'item_id' => $auction->id,
                    'message' => "You won the auction \"{$auction->name}\" from {$seller->username} for " . number_format($auction->current_bid) . " GSCoins."
                ],
                'is_read' => false,
            ]);

            // Create notification for the SELLER
            Notification::create([
                'user_id' => $seller->id,
                'type' => 'auction_end_seller',
                'data' => [
                    'winner' => $winner->username,
                    'winner_id' => $winner->id,
                    'amount' => $auction->current_bid,
                    'item' => $auction->name,
                    'item_id' => $auction->id,
                    'message' => "Your auction \"{$auction->name}\" ended. {$winner->username} won with a bid of " . number_format($auction->current_bid) . " GSCoins."
                ],
                'is_read' => false,
            ]);

            // Notify other bidders that they lost
            $otherBidders = AuctionBid::where('auction_item_id', $auction->id)
                ->where('user_id', '!=', $winner->id)
                ->with('user')
                ->get()
                ->pluck('user')
                ->unique();

            foreach ($otherBidders as $bidder) {
                Notification::create([
                    'user_id' => $bidder->id,
                    'type' => 'auction_lost',
                    'data' => [
                        'winner' => $winner->username,
                        'winner_id' => $winner->id,
                        'amount' => $auction->current_bid,
                        'item' => $auction->name,
                        'item_id' => $auction->id,
                        'message' => "You lost the auction \"{$auction->name}\". Final winning bid: " . number_format($auction->current_bid) . " GSCoins by {$winner->username}."
                    ],
                    'is_read' => false,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Auction ended successfully',
            'winner_message' => $winnerMessage,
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
                    'username' => $bid->user->username ?? 'Unknown User',
                    'bid' => (int)$bid->highest_bid
                ];
            });

        return response()->json($leaderboard);
    }
}