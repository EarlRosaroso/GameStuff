<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AuctionItem;
use Carbon\Carbon;

class UnlockTradableItems extends Command
{
    protected $signature = 'auction:unlock-tradable';
    protected $description = 'Unlock auction items whose trade lock has expired';

    public function handle()
    {
        $now = Carbon::now();

        // Update all items where trade_locked_until has passed, listing_status is 0, bot_status is holding, not processing, and end_time is still ahead
        $updated = AuctionItem::where('listing_status', '0')   // string '0' = locked
            ->whereNotNull('trade_locked_until')
            ->where('trade_locked_until', '<=', $now)           // trade lock expired
            ->where('bot_status', 'holding')                     // still held by bot
            ->where('processing', '0')                           // skip items currently processing
            ->notTakenDown()
            ->where('end_time', '>', $now)                      // an ended auction stays closed until the seller relists it
            ->update(['listing_status' => '1']);                // unlock for listing

        $this->info("✅ $updated auction items unlocked for listing.");
    }
}
