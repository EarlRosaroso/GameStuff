<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\WatchlistItem;
use App\Services\ChatServer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyEndingAuctions extends Command
{
    protected $signature = 'app:notify-ending-auctions';

    protected $description = 'Notify users when an auction on their watchlist ends within an hour';

    public function handle()
    {
        $watches = WatchlistItem::with('auctionItem')
            ->whereHas('auctionItem', fn ($auctions) => $auctions->active()
                ->where('end_time', '<=', now()->addHour())
                ->whereColumn('auction_items.user_id', '!=', 'watchlist_items.user_id')
                ->where(fn ($query) => $query->whereNull('watchlist_items.notified_end_time')
                    ->orWhereColumn('watchlist_items.notified_end_time', '!=', 'auction_items.end_time')))
            ->lazyById();

        foreach ($watches as $watch) {
            DB::transaction(function () use ($watch) {
                $item = $watch->auctionItem;

                // Repeat the check in the update: another run may have sent it since the read
                $claimed = WatchlistItem::whereKey($watch->id)
                    ->where('notified_end_time', $watch->notified_end_time)
                    ->update(['notified_end_time' => $item->end_time]);
                // Removing and adding again makes a new row, so also look for a notification from this run's last hour
                if (!$claimed || Notification::where(['user_id' => $watch->user_id, 'type' => 'auction_ending'])
                    ->where('data->item_id', $item->id)
                    ->where('created_at', '>=', $item->end_time->copy()->subHour())
                    ->exists()) {
                    return;
                }

                $notification = Notification::create([
                    'user_id' => $watch->user_id,
                    'type' => 'auction_ending',
                    'data' => [
                        'item' => $item->name,
                        'item_id' => $item->id,
                        'message' => "The auction for '{$item->name}' on your watchlist ends at {$item->end_time->format('g:i A')}.",
                    ],
                    'is_read' => false,
                ]);

                ChatServer::emit('emit-auction', [
                    'userId' => $watch->user_id,
                    'type' => $notification->type,
                    'payload' => $notification->data,
                ]);
            });
        }
    }
}
