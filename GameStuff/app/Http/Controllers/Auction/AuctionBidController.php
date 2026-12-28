<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\AuctionItem;
use App\Models\AuctionBid;
use App\Models\AuctionTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuctionBidController extends Controller
{
    /**
     * Place a new bid on an auction item
     */
 public function placeBid(Request $request, $itemId)
{   
    $user = $request->user() ?? Auth::user();

    // Block trade-disabled users
    if ($user->trade_disabled) {
        \Log::warning('Bid failed: User is trade banned', [
            'user_id' => $user->id,
            'trade_ban_ends_at' => $user->trade_ban_ends_at
        ]);

        $message = 'You are trade banned';
        if ($user->trade_ban_ends_at) {
            $message .= ' until ' . \Carbon\Carbon::parse($user->trade_ban_ends_at)->format('M d, Y H:i');
        }
        $message .= '.';

        return response()->json(['success' => false, 'message' => $message], 403);
    }
    
    \Log::info('=== BID ATTEMPT STARTED ===', [
        'user_id' => auth()->id(),
        'item_id' => $itemId,
        'amount' => $request->input('amount'),
        'ip' => $request->ip(),
        'user_agent' => $request->userAgent()
    ]);

    try {
        \Log::info('Validating request...');
        $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        $user = $request->user() ?? Auth::user();
        \Log::info('User retrieved', ['user_id' => $user->id, 'username' => $user->username]);

        if (empty($user->steam_id)) {
            \Log::warning('Bid failed: No Steam ID', ['user_id' => $user->id]);
            return response()->json(['success' => false, 'message' => 'You must have a linked Steam account to bid.'], 403);
        }

        $amount = (float) $request->input('amount');
        \Log::info('Amount parsed', ['amount' => $amount]);

        $result = DB::transaction(function () use ($itemId, $user, $amount) {
            \Log::info('Starting database transaction...');
            
            $item = AuctionItem::where('id', $itemId)->lockForUpdate()->firstOrFail();
            \Log::info('Auction item locked', [
                'item_id' => $item->id,
                'item_name' => $item->name,
                'current_bid' => $item->current_bid,
                'starting_bid' => $item->starting_bid,
                'listing_status' => $item->listing_status
            ]);

            if ($item->user_id === $user->id) {
                throw new \Exception("You cannot bid on your own item.");
            }

            if ($item->listing_status === 0) {
                throw new \Exception("This auction is already closed.");
            }

            $currentBid = (float) ($item->current_bid ?? $item->starting_bid);
            \Log::info('Current bid calculated', ['current_bid' => $currentBid]);

            if ($amount <= $currentBid) {
                throw new \Exception("Bid must be higher than the current bid.");
            }

            $availableCoins = $user->gs_coins - $user->locked_gscoins;
            \Log::info('User balance check', [
                'gs_coins' => $user->gs_coins,
                'locked_gscoins' => $user->locked_gscoins,
                'available_coins' => $availableCoins,
                'bid_amount' => $amount
            ]);

            if ($amount > $availableCoins) {
                throw new \Exception("Insufficient GS Coins.");
            }

            $previousBidderId = $item->highest_bidder_id;
            \Log::info('Previous bidder check', ['previous_bidder_id' => $previousBidderId]);

                // Notify + release GSCoins from previous highest bidder
                if ($previousBidderId && $previousBidderId !== $user->id) {
                    $prevUser = \App\Models\User::find($previousBidderId);
                    if ($prevUser) {
                        $prevLockedAmount = $item->current_bid ?? $item->starting_bid;

                        // 🔁 Refund their locked coins
                        $prevUser->locked_gscoins = max(0, $prevUser->locked_gscoins - $prevLockedAmount);
                        $prevUser->gs_coins += $prevLockedAmount;
                        $prevUser->save();

                        // 🔔 Outbid notification
                        $notif = \App\Models\Notification::create([
                            'user_id' => $prevUser->id,
                            'type'    => 'auction_outbid',
                            'data'    => json_encode([
                                'item'           => $item->name,
                                'item_id'        => $item->id,
                                'appid'          => $item->appid,
                                'classid'        => $item->classid,
                                'instanceid'     => $item->instanceid,
                                'steam_asset_id' => $item->steam_asset_id,
                                'new_bidder'     => $user->username,
                                'new_bidder_id'  => $user->id,
                                'new_amount'     => $amount,
                                'prev_amount'    => $prevLockedAmount,
                                'message'        => "You were outbid on '{$item->name}'. Previous bid: {$prevLockedAmount}, new bid: {$amount} by {$user->username}."
                            ]),
                            'is_read' => false,
                        ]);

                        Http::post('http://localhost:3000/emit-auction', [
                            'userId' => $prevUser->id,
                            'type'   => $notif->type,
                            'payload'=> json_decode($notif->data, true),
                        ]);
                    }
                }

                // Lock GSCoins for new bidder
                $user->locked_gscoins += $amount;
                $user->save();

                // Save bid
                $bid = AuctionBid::create([
                    'auction_item_id' => $item->id,
                    'user_id'         => $user->id,
                    'amount'          => $amount,
                ]);

                $item->current_bid = $amount;
                $item->highest_bidder_id = $user->id;

                $auctionClosed = false;

                // --- Close by buyout ---
                if ($item->buyout_price && $amount >= $item->buyout_price) {
                    $item->listing_status = 0;
                    $item->processing = 1;
                    $auctionClosed = true;

                    AuctionTransaction::create([
                        'auction_item_id' => $item->id,
                        'buyer_id'        => $user->id,
                        'seller_id'       => $item->user_id,
                        'price'           => $amount,
                        'status'          => 'pending',
                    ]);
                }

                $item->save();

                // 🔔 New bid notification to seller
                $notif = \App\Models\Notification::create([
                    'user_id' => $item->user_id,
                    'type'    => 'auction_bid',
                    'data'    => json_encode([
                        'bidder'         => $user->username,
                        'bidder_id'      => $user->id,
                        'amount'         => $amount,
                        'item'           => $item->name,
                        'item_id'        => $item->id,
                        'appid'          => $item->appid,
                        'classid'        => $item->classid,
                        'instanceid'     => $item->instanceid,
                        'steam_asset_id' => $item->steam_asset_id,
                        'message'        => "Your item '{$item->name}' received a new bid of {$amount} GSCoins from {$user->username}."
                    ]),
                    'is_read' => false,
                ]);

                Http::post('http://localhost:3000/emit-auction', [
                    'userId' => $item->user_id,
                    'type'   => $notif->type,
                    'payload'=> json_decode($notif->data, true),
                ]);

                // --- If auction closed (buyout or expired) ---
                if ($auctionClosed || $item->listing_status === 0) {
                    // Winner = current highest bidder
                    $winner = $user;
                    $sellerName = $item->user->username ?? 'Unknown';

                    // Winner notification
                    $winNotif = \App\Models\Notification::create([
                        'user_id' => $winner->id,
                        'type'    => 'auction_won',
                        'data'    => json_encode([
                            'item'    => $item->name,
                            'item_id' => $item->id,
                            'amount'  => $amount,
                            'seller'  => $sellerName,
                            'message' => "You won the auction for '{$item->name}' with {$amount} GSCoins!"
                        ]),
                        'is_read' => false,
                    ]);

                    Http::post('http://localhost:3000/emit-auction', [
                        'userId' => $winner->id,
                        'type'   => $winNotif->type,
                        'payload'=> json_decode($winNotif->data, true),
                    ]);

                    // Seller notification (dedicated)
                    $sellerNotif = \App\Models\Notification::create([
                        'user_id' => $item->user_id,
                        'type'    => 'auction_end_seller',
                        'data'    => json_encode([
                            'item'    => $item->name,
                            'item_id' => $item->id,
                            'winner'  => $winner->username,
                            'amount'  => $amount,
                            'message' => "Your auction for '{$item->name}' has ended. Winner: {$winner->username} ({$amount} GSCoins)."
                        ]),
                        'is_read' => false,
                    ]);

                    Http::post('http://localhost:3000/emit-auction', [
                        'userId' => $item->user_id,
                        'type'   => $sellerNotif->type,
                        'payload'=> json_decode($sellerNotif->data, true),
                    ]);

                    // Losers
                    $losers = \App\Models\AuctionBid::where('auction_item_id', $item->id)
                        ->where('user_id', '!=', $winner->id)
                        ->distinct()
                        ->pluck('user_id');

                    foreach ($losers as $loserId) {
                        $loseNotif = \App\Models\Notification::create([
                            'user_id' => $loserId,
                            'type'    => 'auction_lost',
                            'data'    => json_encode([
                                'item'    => $item->name,
                                'item_id' => $item->id,
                                'winner'  => $winner->username,
                                'amount'  => $amount,
                                'message' => "You lost the auction for '{$item->name}'. Final winning bid: {$amount} GSCoins by {$winner->username}."
                            ]),
                            'is_read' => false,
                        ]);

                        Http::post('http://localhost:3000/emit-auction', [
                            'userId' => $loserId,
                            'type'   => $loseNotif->type,
                            'payload'=> json_decode($loseNotif->data, true),
                        ]);
                    }

                    // 🔔 Emit reload event to all users in auction room
                    // Delay 0.5–1 second
                    usleep(500_000); // 500,000 microseconds = 0.5s

                    Http::post('http://localhost:3000/emit-auction-finished', [
                        'auctionId' => $item->id,
                    ]);

                    // End broadcast to all participants
                    $participants = \App\Models\AuctionBid::where('auction_item_id', $item->id)
                        ->distinct()
                        ->pluck('user_id');

                    foreach ($participants as $pid) {
                        $endNotif = \App\Models\Notification::create([
                            'user_id' => $pid,
                            'type'    => 'auction_end',
                            'data'    => json_encode([
                                'item'    => $item->name,
                                'item_id' => $item->id,
                                'winner'  => $winner->username,
                                'amount'  => $amount,
                                'message' => "Auction for '{$item->name}' has ended. Winner: {$winner->username} ({$amount} GSCoins)."
                            ]),
                            'is_read' => false,
                        ]);

                        Http::post('http://localhost:3000/emit-auction', [
                            'userId' => $pid,
                            'type'   => $endNotif->type,
                            'payload'=> json_decode($endNotif->data, true),
                        ]);
                    }
                }

                \Log::info('Bid transaction completed successfully');
                return [
                    'amount'   => $bid->amount,
                    'username' => $user->username,
                    'time'     => $bid->created_at->toDateTimeString(),
                    'closed'   => $auctionClosed,
                ];
            });

            \Log::info('=== BID SUCCESSFUL ===', $result);

            // Calculate new available balance
            $newAvailableBalance = $user->gs_coins - $user->locked_gscoins;

            return response()->json(array_merge([
                'success' => true,
                'new_balance' => $newAvailableBalance, // Add this
                'gs_coins' => $user->gs_coins, // Total coins
                'locked_gscoins' => $user->locked_gscoins, // Locked coins
            ], $result));

            } catch (\Exception $e) {
            \Log::error('=== BID FAILED ===', [
                'user_id' => auth()->id(),
                'item_id' => $itemId,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function leaderboard($itemId)
    {
        $topBidders = AuctionBid::where('auction_item_id', $itemId)
            ->select('user_id', DB::raw('MAX(amount) as bid'))
            ->groupBy('user_id')
            ->with('user:id,username')
            ->orderByDesc('bid')
            ->get()
            ->map(fn($b) => [
                'username' => $b->user->username,
                'bid' => $b->bid,
            ]);
            
        return response()->json($topBidders);
    }

    public function endAuction($auctionId)
    {
        $auction = AuctionItem::find($auctionId);

        if (!$auction) {
            return response()->json(['error' => 'Auction not found'], 404);
        }

        $auction->listing_status = 0; // mark as ended
        $auction->save();

        // Emit real-time event (via your Node.js socket server)
        $data = [
            'auction_id' => $auction->id,
            'message' => 'The auction has ended!',
            'winner_id' => $auction->highest_bidder_id,
        ];

        // Example using HTTP call to Node.js
        Http::post('http://localhost:3000/auction-ended', $data);

        return response()->json(['success' => true]);
    }
}
