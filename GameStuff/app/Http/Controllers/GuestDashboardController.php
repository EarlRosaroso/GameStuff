<?php

namespace App\Http\Controllers;

use App\Models\MarketItem;
use App\Models\AuctionItem;
use App\Services\MarketFilters;
use Illuminate\Http\Request;
use Carbon\Carbon;

class GuestDashboardController extends Controller
{
    public function index(Request $request)
    {
        // 🔒 If user is logged in, send them to the proper dashboard
        if (auth()->check()) {
            session()->reflash(); // or a message for this page is lost

            return redirect()->route('user.dashboard');
        }

        $now = Carbon::now(); 

        $market = MarketItem::notTakenDown()
            ->where('bot_status', 'holding')
            ->where('trade_locked_until', '<', $now);

        $auctions = AuctionItem::notTakenDown()
            ->where('bot_status', 'holding')
            ->where('listing_status', 1)
            ->where('end_time', '>', $now)
            ->where('trade_locked_until', '<', $now);

        $total = $market->clone()->count() + $auctions->clone()->count();
        $endingSoon = $auctions->clone()->orderBy('end_time')->latest()->take(2)->get();
        $pictured = $market->clone()->where('icon_url', '!=', '')->orderByDesc('price')->latest()->first();

        // One list of both tables: first only the ids of the page, then the items
        $filters = new MarketFilters($request, 'items');
        $columns = ['id', 'name', 'created_at'];
        $pages = $filters->paginate(match ($filters->type) {
            'market' => $filters->apply($market, $columns),
            'auction' => $filters->apply($auctions, $columns),
            default => $filters->apply($market, $columns)->unionAll($filters->apply($auctions, $columns)),
        });
        $ids = $pages->getCollection()->groupBy('listing')->map->pluck('id');
        $items = [
            'market' => MarketItem::with('user.profile')->findMany($ids['market'] ?? [])->keyBy('id'),
            'auction' => AuctionItem::with('user.profile')->findMany($ids['auction'] ?? [])->keyBy('id'),
        ];
        $pages->setCollection($pages->getCollection()->map(fn ($row) => $items[$row->listing][$row->id] ?? null)->filter());

        return view('guest.dashboard', compact('pages', 'filters', 'total', 'endingSoon', 'pictured'));
    }
}
