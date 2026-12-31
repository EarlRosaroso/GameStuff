<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MarketTransaction;
use App\Models\AuctionTransaction;

class UserTransactionsController extends Controller
{
    // Show the completed market or auction transactions, with totals over all of them
    public function index(Request $request)
    {
        $type = $request->query('type') === 'auction' ? 'auction' : 'market';
        $itemRelation = $type === 'auction' ? 'auctionItem' : 'item';

        $completed = [
            'market' => MarketTransaction::where('market_transactions.status', 'completed'),
            'auction' => AuctionTransaction::where('auction_transactions.status', 'completed'),
        ];
        $counts = array_map(fn ($query) => $query->count(), $completed);
        $query = fn () => $completed[$type]->clone();

        $totals = $query()->toBase()->selectRaw('SUM(price) AS coins, AVG(price) AS average, MAX(price) AS highest')->first();
        $topSeller = $query()->select('seller_id')->whereHas('seller')
            ->groupBy('seller_id')->orderByRaw('SUM(price) DESC')->orderBy('seller_id')->first()?->seller;
        $topGame = $query()->join("{$type}_items", "{$type}_items.id", '=', "{$type}_item_id")
            ->groupBy('appid')->orderByRaw('COUNT(*) DESC')->orderBy('appid')->value('appid');

        $transactions = $query()->with([$itemRelation, 'buyer', 'seller'])
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.user-transactions', compact('type', 'itemRelation', 'counts', 'totals', 'topSeller', 'topGame', 'transactions'));
    }
}
