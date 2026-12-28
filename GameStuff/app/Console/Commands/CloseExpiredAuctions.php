<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AuctionItems;
// You need to include the Http Facade if your closeAuction function relies on it.
// Assuming your model is using the Http Facade, it should already be available or imported there.
// If your model is in fact NOT using Http::post, you can remove the Http::post calls here
// and ensure the logic is only inside the model's closeAuction method.

class CloseExpiredAuctions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:close-expired-auctions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close auctions that have ended based on end_time';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Starting to close expired auctions...");

        // Get all auctions where listing_status = 1 (active) and end_time has passed
        // We ensure only items that are not already processing/closed are selected,
        // though the model function provides a final check.
        $auctions = AuctionItems::where('listing_status', 1)
                                ->where('end_time', '<=', now())
                                ->get();
                                
        $count = $auctions->count();
        $this->info("Found {$count} expired auction(s) to process.");

        foreach ($auctions as $auction) {
            // ⭐ CORE CHANGE: Call the model's closeAuction function
            // This function handles the status change, saving, notifications, refunds, and emits.
            $auction->closeAuction();

            $this->info("Auction ID {$auction->id} has been processed via closeAuction().");
        }
        
        $this->info("Finished closing expired auctions.");
    }
}