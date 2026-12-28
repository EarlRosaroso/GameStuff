<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;   // ← add this
use App\Models\AuctionItem;
use App\Models\MarketItem;
use Carbon\Carbon;

class CloseINCListings extends Command
{
    protected $signature = 'items:close-incomplete';
    protected $description = 'Cancel market and auction listings stuck for over 5 minutes and tamper their IDs';

    public function handle()
    {
        $cutoff = Carbon::now()->subMinutes(5);

        Log::info('⏳ Running items:close-incomplete...');

        // --- Auction Items ---
        $auctionItems = AuctionItem::where('bot_status', 'pending')
            ->where('created_at', '<=', $cutoff)
            ->get();

        $auctionCancelled = 0;

        foreach ($auctionItems as $item) {
            $item->bot_status = 'cancelled';
            $item->steam_asset_id .= '_c';
            $item->classid        .= '_c';
            $item->instanceid     .= '_c';
            $item->save();
            $auctionCancelled++;
        }

        // --- Market Items ---
        $marketItems = MarketItem::where('bot_status', 'pending')
            ->where('created_at', '<=', $cutoff)
            ->get();

        $marketCancelled = 0;

        foreach ($marketItems as $item) {
            $item->bot_status = 'cancelled';
            $item->steam_asset_id .= '_c';
            $item->classid        .= '_c';
            $item->instanceid     .= '_c';
            $item->save();
            $marketCancelled++;
        }

        if ($auctionCancelled === 0 && $marketCancelled === 0) {
            $msg = '⚠️ No items needed cancelling.';
            $this->info($msg);
            Log::info($msg);
        } else {
            $msg1 = "✅ $auctionCancelled auction items cancelled and tampered.";
            $msg2 = "✅ $marketCancelled market items cancelled and tampered.";
            $this->info($msg1);
            $this->info($msg2);
            Log::info($msg1);
            Log::info($msg2);
        }

        Log::info('✅ Finished items:close-incomplete.');
    }
}
