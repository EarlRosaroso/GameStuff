<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\AuctionTransaction;

class UserListingHistoryController extends Controller
{
    /**
     * Show user's market listing history
     */
    public function marketHistory(Request $request)
    {
        $userId = auth()->id();
        $filter = $request->get('filter', 'all');

        $transactions = \App\Models\Transaction::with(['item', 'buyer', 'seller'])
            ->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)
                  ->orWhere('seller_id', $userId);
            })
            ->when($filter !== 'all', function ($q) use ($filter) {
                $gameAppIds = [
                    'cs2' => 7300,
                    'dota2' => 570,
                    'csgo' => 730,
                ];
                if (isset($gameAppIds[$filter])) {
                    $q->whereHas('item', function ($sub) use ($gameAppIds, $filter) {
                        $sub->where('appid', $gameAppIds[$filter]);
                    });
                }
            })
            ->latest()
            ->get();

        return view('user.market-history', compact('transactions', 'filter'));
    }

    /**
     * Show user's auction history
     */
    public function auctionHistory(Request $request)
    {
        $userId = auth()->id();
        $filter = $request->get('filter', 'all');

        $auctiontransactions = \App\Models\AuctionTransaction::with(['auctionItem', 'buyer', 'seller'])
            ->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)
                ->orWhere('seller_id', $userId);
            })
            ->when($filter !== 'all', function ($q) use ($filter) {
                $gameAppIds = [
                    'cs2' => 730,
                    'dota2' => 570,
                ];
                if (isset($gameAppIds[$filter])) {
                    $q->whereHas('auctionItem', function ($sub) use ($gameAppIds, $filter) {
                        $sub->where('appid', $gameAppIds[$filter]);
                    });
                }
            })
            ->latest()
            ->get();

        return view('user.auction-history', compact('auctiontransactions', 'filter'));
    }
}
