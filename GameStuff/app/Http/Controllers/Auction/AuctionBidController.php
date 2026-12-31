<?php

namespace App\Http\Controllers\Auction;

use App\Http\Controllers\Controller;
use App\Services\ChatServer;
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
            'amount' => 'required|integer|min:1',
        ]);

        $user = $request->user() ?? Auth::user();
        \Log::info('User retrieved', ['user_id' => $user->id, 'username' => $user->username]);

        if (empty($user->steam_id)) {
            \Log::warning('Bid failed: No Steam ID', ['user_id' => $user->id]);
            return response()->json(['success' => false, 'message' => 'You must have a linked Steam account to bid.'], 403);
        }

        $amount = (int) $request->input('amount');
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
                throw new \DomainException("You cannot bid on your own item.");
            }

            if (!$item->is_active) {
                throw new \DomainException("This auction is not open for bids.");
            }

            $currentBid = (int) ($item->current_bid ?? $item->starting_bid);
            \Log::info('Current bid calculated', ['current_bid' => $currentBid]);

            if ($amount <= $currentBid) {
                throw new \DomainException("Bid must be higher than the current bid.");
            }

            $buyoutPrice = $item->effective_buyout_price;
            $isBuyout = $buyoutPrice && $amount >= $buyoutPrice;
            if ($isBuyout) {
                $amount = $buyoutPrice;
            }

            $previousBidderId = $item->highest_bidder_id;
            \Log::info('Previous bidder check', ['previous_bidder_id' => $previousBidderId]);

            // Notifications lock their user's row too (foreign key), so lock everyone they go to as well
            $users = User::lockInOrder([
                $user->id,
                $previousBidderId,
                $item->user_id,
                ...($isBuyout ? AuctionBid::where('auction_item_id', $item->id)->pluck('user_id') : []),
            ]);
            $bidder = $users->get($user->id);
            $prevUser = $users->get($previousBidderId);
            $prevLockedAmount = $currentBid;

            // Release the bid being replaced first: it may be this bidder's own
            $prevUser?->releaseCoins($prevLockedAmount);

            \Log::info('User balance check', [
                'gs_coins' => $bidder->gs_coins,
                'locked_gscoins' => $bidder->locked_gscoins,
                'bid_amount' => $amount
            ]);

            if (!$bidder->hasSufficientCoins($amount)) {
                throw new \DomainException("Insufficient GSCoins.");
            }

                // Notify the previous highest bidder
                if ($previousBidderId && $previousBidderId !== $user->id) {
                    if ($prevUser) {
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

                        ChatServer::emit('emit-auction', [
                            'userId' => $prevUser->id,
                            'type'   => $notif->type,
                            'payload'=> json_decode($notif->data, true),
                        ]);
                    }
                }

                // Lock GSCoins for new bidder
                $bidder->reserveCoins($amount);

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
                if ($isBuyout) {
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

                ChatServer::emit('emit-auction', [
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

                    ChatServer::emit('emit-auction', [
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

                    ChatServer::emit('emit-auction', [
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

                        ChatServer::emit('emit-auction', [
                            'userId' => $loserId,
                            'type'   => $loseNotif->type,
                            'payload'=> json_decode($loseNotif->data, true),
                        ]);
                    }

                    // 🔔 Emit reload event to all users in auction room
                    ChatServer::emit('emit-auction-finished', [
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

                        ChatServer::emit('emit-auction', [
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

            ChatServer::emit('emit-bid', [
                'auctionId'  => (int) $itemId,
                'newBid'     => $result['amount'],
                'bidderName' => $result['username'],
                'time'       => now()->toISOString(),
            ]);

            $user->refresh();

            return response()->json(array_merge([
                'success' => true,
                'new_balance' => $user->gs_coins, // Add this
                'gs_coins' => $user->gs_coins, // Spendable coins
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
            
            // Only these are written for users; anything else can hold SQL or paths
            $message = $e instanceof \DomainException || $e instanceof \Illuminate\Validation\ValidationException
                ? $e->getMessage() : 'Your bid could not be placed. Please try again later.';

            return response()->json(['success' => false, 'message' => $message], 422);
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

        $auction->closeAuction();

        return response()->json(['success' => true]);
    }
}
