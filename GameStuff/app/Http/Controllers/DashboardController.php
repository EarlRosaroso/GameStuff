<?php

namespace App\Http\Controllers;

use App\Models\MarketItem;
use App\Models\AuctionItem;
use App\Services\MarketFilters;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;

class DashboardController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = auth()->user();
        $now = Carbon::now(); 

        // Listed Steam items
        $market = MarketItem::notTakenDown()
            ->whereIn('bot_status', ['holding', 'trading'])
            ->where('trade_locked_until', '<', $now);

        // Listed Auction items
        $auctions = AuctionItem::notTakenDown()
            ->where('bot_status', 'holding')
            ->where('listing_status', 1)
            ->where('end_time', '>', $now)
            ->where('trade_locked_until', '<', $now);

        // Counted and pictured from all items, not only the page
        $marketCounts = $market->clone()->groupBy('appid')->selectRaw('appid, COUNT(*) AS total')->pluck('total', 'appid');
        $auctionCount = $auctions->clone()->count();
        $pictured = collect([730, 570])->mapWithKeys(fn ($appid) => [
            $appid => $market->clone()->where('appid', $appid)->where('icon_url', '!=', '')->latest()->first(),
        ]);
        $endingSoon = $auctions->clone()->orderBy('end_time')->latest()->take(3)->get();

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
        $ranked = fn ($items, $type) => $items->clone()->with('user.profile')->whereIn('id', array_keys($ranks[$type]))->latest()->get();
        $RecommendedItems = $ranked($market, 'market')
            ->concat($ranked($auctions, 'auction'))
            ->sortBy(fn ($item) => $ranks[$item instanceof AuctionItem ? 'auction' : 'market'][$item->id])
            ->values();

        $marketFilters = new MarketFilters($request, 'listed', 'market_');
        $auctionFilters = new MarketFilters($request, 'auction', 'auction_');
        $ListedItems = $marketFilters->paginate($marketFilters->apply($market)->with('user.profile'));
        $AuctionItems = $auctionFilters->paginate($auctionFilters->apply($auctions)->with('user.profile'));

        return view('user.dashboard', compact(
            'user', 'ListedItems', 'AuctionItems', 'marketFilters', 'auctionFilters', 'marketCounts', 'auctionCount',
            'pictured', 'endingSoon', 'RecommendedItems', 'summary', 'updatedAt'
        ));
    }
}
