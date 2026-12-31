<?php

namespace App\Http\Controllers;

use App\Models\MarketItem;
use App\Models\AuctionItem;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();
        $now = Carbon::now(); 

        // Listed Steam items
        $ListedItems = MarketItem::with('user.profile')
            ->notTakenDown()
            ->whereIn('bot_status', ['holding', 'trading'])
            ->where('trade_locked_until', '<', $now)
            ->orderBy('created_at', 'desc')
            ->get();

        // Listed Auction items
        $AuctionItems = AuctionItem::with('user.profile')
            ->notTakenDown()
            ->where('bot_status', 'holding')
            ->where('listing_status', 1)
            ->where('end_time', '>', $now)
            ->where('trade_locked_until', '<', $now)
            ->orderBy('created_at', 'desc')
            ->get();

        // === Popular hero items ===
        $summary = null;
        $jsonPath = base_path('python/recommended_items.json'); // points to your Python output
        $data = File::exists($jsonPath) ? File::json($jsonPath) : null;

        $updatedAt = rescue(fn () => Carbon::createFromFormat('Y-m-d H:i:s', $data['patch_date'] ?? ''), report: false);

        // An old summary describes numbers that no longer hold
        if (!empty($data['summary']) && $updatedAt?->gte($now->copy()->subDays(30))) {
            $summary = str_replace('**', '', $data['summary']);
        }

        // Best hero rank of each item, by type: market and auction ids overlap
        $ranks = ['market' => [], 'auction' => []];

        foreach ($data['recommended_heroes'] ?? [] as $heroRec) {
            $rank = $heroRec['investmentRank'] ?? 99; // Default high rank

            foreach ($heroRec['recommendedItemsList'] as $itemRec) {
                $itemId = $itemRec['item_id'] ?? null;
                $itemType = $itemRec['type'] ?? null;

                if (!empty($itemId) && isset($ranks[$itemType])) {
                    $ranks[$itemType][$itemId] = min($rank, $ranks[$itemType][$itemId] ?? $rank);
                }
            }
        }

        // Pick from the listed items: the file can name items that were sold or returned since
        $RecommendedItems = $ListedItems->filter(fn ($item) => isset($ranks['market'][$item->id]))
            ->concat($AuctionItems->filter(fn ($item) => isset($ranks['auction'][$item->id])))
            ->sortBy(fn ($item) => $ranks[$item instanceof AuctionItem ? 'auction' : 'market'][$item->id])
            ->values();

        return view('user.dashboard', compact('user', 'ListedItems', 'AuctionItems', 'RecommendedItems', 'summary', 'updatedAt'));
    }
}
