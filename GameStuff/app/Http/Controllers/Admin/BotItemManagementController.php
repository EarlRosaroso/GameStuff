<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketItem;
use App\Models\AuctionItem;
use App\Models\Notification;
use App\Models\User;
use App\Services\ChatServer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BotItemManagementController extends Controller
{
    public function index()
    {
        $held = fn ($model) => $model::with('user:id,username')->whereIn('bot_status', ['holding', 'trading'])->get();

        [$locked, $tradable] = $held(MarketItem::class)->partition(fn ($item) => $item->trade_locked_until?->isFuture());
        [$listed, $notListed] = $held(AuctionItem::class)->partition(fn ($item) => $item->listing_status == 1);

        return view('admin.gamestuff-inventory', ['sections' => [
            'marketTradable' => ['Market tradable', $tradable],
            'marketLocked' => ['Market trade-locked', $locked],
            'auctionListed' => ['Auction listed', $listed],
            'auctionNotListed' => ['Auction not listed', $notListed],
        ]]);
    }

    /**
     * Take a listing off the site. The bot keeps the item until the seller takes it back.
     */
    public function takeDown(Request $request, string $type, $id)
    {
        $reason = $request->validate(['takedown_reason' => 'required|string|max:500'], [
            'takedown_reason.required' => 'Please give a reason for taking the listing down.',
            'takedown_reason.max' => 'The reason can have 500 characters at most.',
        ])['takedown_reason'];

        [$status, $message] = DB::transaction(function () use ($type, $id, $reason) {
            $item = ($type === 'auction' ? AuctionItem::class : MarketItem::class)::lockForUpdate()->findOrFail($id);

            if (!$item->can_be_taken_down) {
                return ['error', 'This listing cannot be taken down: it is sold, in a trade or already taken down.'];
            }

            // Notifications lock their user's row too, so lock everyone who gets one
            $bidderId = $item->highest_bidder_id;
            $bidder = User::lockInOrder([$item->user_id, $bidderId])->get($bidderId);
            $notify = fn ($userId, $notification, $message) => Notification::create([
                'user_id' => $userId,
                'type' => $notification,
                'data' => ['listing' => $type, 'item_id' => $item->id, 'message' => $message],
                'is_read' => false,
            ]);

            if ($bidder) {
                $bidder->releaseCoins($item->current_bid);
                $notify($bidder->id, 'auction_cancelled', "The auction for '{$item->name}' was taken down by an admin. Your {$item->current_bid} GSCoins were returned.");
            }

            if ($type === 'auction') {
                $item->fill([
                    'listing_status' => 0,
                    'highest_bidder_id' => null, // or the seller cannot take the item back
                    'current_bid' => $item->starting_bid,
                    'end_time' => min($item->end_time, now()), // the unlock job must see it has ended
                ]);
                ChatServer::emit('emit-auction-finished', ['auctionId' => $item->id]); // open pages reload
            }

            $item->takedown_reason = $reason;
            $item->save();
            $notify($item->user_id, 'listing_taken_down', "Your listing '{$item->name}' was taken down by an admin. You can take the item back on your listings page. Reason: {$reason}");

            return ['success', "The listing '{$item->name}' was taken down."];
        });

        return redirect()->back()->with($status, $message);
    }
}
