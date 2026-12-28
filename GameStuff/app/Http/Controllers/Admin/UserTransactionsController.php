<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MarketTransaction;
use App\Models\AuctionTransaction;
use App\Models\User;

class UserTransactionsController extends Controller
{
    // Show ALL transactions (market + auction) with stats
    public function index()
    {
        $marketTransactions = MarketTransaction::where('status', 'completed')
            ->with(['item', 'buyer', 'seller']) // item contains appid
            ->orderBy('created_at', 'desc')
            ->get();

        $auctionTransactions = AuctionTransaction::where('status', 'completed')
            ->with(['auctionItem', 'buyer', 'seller']) // auctionItem contains appid
            ->orderBy('created_at', 'desc')
            ->get();

        $all = $marketTransactions->merge($auctionTransactions);
        $stats = $this->generateStats($all);

        return view('admin.user-transactions', compact(
            'marketTransactions',
            'auctionTransactions',
            'stats'
        ));
    }

    // Show transactions for SPECIFIC user
    public function showUser($id)
    {
        $user = User::findOrFail($id);

        $marketTransactions = MarketTransaction::where(function ($q) use ($id) {
                $q->where('buyer_id', $id)->orWhere('seller_id', $id);
            })
            ->where('status', 'completed')
            ->with(['item', 'buyer', 'seller'])
            ->orderBy('created_at', 'desc')
            ->get();

        $auctionTransactions = AuctionTransaction::where(function ($q) use ($id) {
                $q->where('buyer_id', $id)->orWhere('seller_id', $id);
            })
            ->where('status', 'completed')
            ->with(['auctionItem', 'buyer', 'seller'])
            ->orderBy('created_at', 'desc')
            ->get();

        $all = $marketTransactions->merge($auctionTransactions);
        $stats = $this->generateStats($all);

        return view('admin.user-transactions', compact(
            'user',
            'marketTransactions',
            'auctionTransactions',
            'stats'
        ));
    }

    // ✅ Combined stats for ALL transactions
    private function generateStats($transactions)
    {
        return [
            'total'             => $transactions->count(),
            'total_volume'      => $transactions->sum('price'),
            'avg_price'         => $transactions->avg('price') ?? 0,
            'monthly_data'      => $this->getMonthlyData($transactions),
            'game_distribution' => $this->getGameDistribution($transactions),
            'price_ranges'      => $this->getPriceRanges($transactions),
            'top_partners'      => $this->getTopTradingPartners($transactions),
        ];
    }

    // ✅ Monthly transaction data
    private function getMonthlyData($items)
    {
        return $items->groupBy(fn($item) => $item->created_at->format('Y-m'))
            ->map(fn($month) => [
                'count' => $month->count(),
                'total' => $month->sum('price'),
                'avg'   => $month->avg('price') ?? 0,
            ]);
    }

    // ✅ Game stats using related item/appid or auctionItem/appid
    private function getGameDistribution($items)
    {
        $grouped = $items->groupBy(function ($t) {
            if ($t->item) {
                return $t->item->appid ?? 'unknown';
            }
            if ($t->auctionItem) {
                return $t->auctionItem->appid ?? 'unknown';
            }
            return 'unknown';
        });

        return $grouped->map(function ($group) {
            return [
                'count'        => $group->count(),
                'total_volume' => $group->sum('price'),
                'avg_price'    => $group->avg('price') ?? 0,
            ];
        });
    }

    // ✅ Price range distribution chart
    private function getPriceRanges($items)
    {
        $ranges = ['0-100'=>0,'101-500'=>0,'501-1000'=>0,'1001-5000'=>0,'5000+'=>0];

        foreach ($items as $t) {
            $p = (float) ($t->price ?? 0);
            if ($p <= 100) $ranges['0-100']++;
            elseif ($p <= 500) $ranges['101-500']++;
            elseif ($p <= 1000) $ranges['501-1000']++;
            elseif ($p <= 5000) $ranges['1001-5000']++;
            else $ranges['5000+']++;
        }

        return $ranges;
    }

    // ✅ Top trading users & volume
    private function getTopTradingPartners($transactions)
    {
        $partners = [];

        foreach ($transactions as $t) {
            if ($t->buyer && $t->seller) {
                $seller = $t->seller->username;
                $buyer  = $t->buyer->username;

                $partners[$seller]['username'] = $seller;
                $partners[$seller]['sales_to'] = ($partners[$seller]['sales_to'] ?? 0) + 1;
                $partners[$seller]['total_volume'] = ($partners[$seller]['total_volume'] ?? 0) + $t->price;

                $partners[$buyer]['username'] = $buyer;
                $partners[$buyer]['purchases_from'] = ($partners[$buyer]['purchases_from'] ?? 0) + 1;
                $partners[$buyer]['total_volume'] = ($partners[$buyer]['total_volume'] ?? 0) + $t->price;
            }
        }

        return collect($partners)->sortByDesc('total_volume')->take(10);
    }
}
