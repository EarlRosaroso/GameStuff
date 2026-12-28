<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuctionTransaction;
use App\Models\AuctionItem;
use App\Models\User;

class AuctionController extends Controller
{
    // Show auction transaction history for the authenticated user
    public function showHistory(Request $request)
    {
        $user = auth()->user();
        $filter = $request->get('filter', 'all');

        // ✅ Show both pending and completed in history
        $transactions = AuctionTransaction::where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->whereIn('status', ['completed', 'pending'])
            ->with(['auctionItem', 'buyer', 'seller'])
            ->orderBy('created_at', 'desc')
            ->get();

        // ✅ Game filter still works normally
        if ($filter !== 'all') {
            $gameId = $filter === 'cs2' ? 730 : 570;
            $transactions = $transactions->filter(function ($transaction) use ($gameId) {
                return $transaction->auctionItem && $transaction->auctionItem->appid == $gameId;
            });
        }

        return view('user.auction-history', [
            'auctiontransactions' => $transactions,
            'filter' => $filter
        ]);
    }

    // Show statistics for completed auction transactions only
    public function showStatistics()
    {
        $user = auth()->user();

        // Eager-load auctionItem, buyer, seller
        $transactions = AuctionTransaction::where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->where('status', 'completed')
            ->with(['auctionItem', 'buyer', 'seller'])
            ->orderBy('created_at', 'desc')
            ->get();

        $purchasedItems = $transactions->where('buyer_id', $user->id);
        $soldItems = $transactions->where('seller_id', $user->id);

        $stats = [
            'purchased' => [
                'total' => $purchasedItems->count(),
                'total_spent' => $purchasedItems->sum('price'),
                'avg_price' => $purchasedItems->avg('price') ?? 0,
                'monthly_data' => $this->getMonthlyData($purchasedItems),
                'game_distribution' => $this->getGameDistribution($purchasedItems),
                'price_ranges' => $this->getPriceRanges($purchasedItems),
            ],
            'sold' => [
                'total' => $soldItems->count(),
                'total_earned' => $soldItems->sum('price'),
                'avg_price' => $soldItems->avg('price') ?? 0,
                'monthly_data' => $this->getMonthlyData($soldItems),
                'game_distribution' => $this->getGameDistribution($soldItems),
                'price_ranges' => $this->getPriceRanges($soldItems),
            ]
        ];

        return view('user.auction-statistics', compact('stats', 'transactions'));
    }

    private function getMonthlyData($items)
    {
        return $items->groupBy(function ($item) {
            return $item->created_at->format('Y-m');
        })->map(function ($monthItems) {
            return [
                'count' => $monthItems->count(),
                'total' => $monthItems->sum('price'),
                'avg' => $monthItems->avg('price') ?? 0,
            ];
        });
    }

    private function getGameDistribution($items)
    {
        $distribution = [];

        // Map appid to game name
        $gameNames = [
            730 => 'Counter-Strike 2',
            570 => 'Dota 2',
        ];

        foreach ($items as $transaction) {
            $auctionItem = $transaction->auctionItem;
            $appid = $auctionItem->appid ?? null;

            if ($appid) {
                // Get the proper game name or fallback
                $gameName = $gameNames[$appid] ?? 'Unknown';

                if (!isset($distribution[$gameName])) {
                    $distribution[$gameName] = 0;
                }
                $distribution[$gameName]++;
            }
        }

        // Sort descending by count
        return collect($distribution)->sortDesc();
    }

    private function getPriceRanges($items)
    {
        // Example: define your ranges here
        $ranges = [
            '0-100' => 0,
            '101-500' => 0,
            '501-1000' => 0,
            '1001-5000' => 0,
            '5000+' => 0,
        ];

        foreach ($items as $item) {
            $price = $item->price;

            if ($price <= 100) $ranges['0-100']++;
            elseif ($price <= 500) $ranges['101-500']++;
            elseif ($price <= 1000) $ranges['501-1000']++;
            elseif ($price <= 5000) $ranges['1001-5000']++;
            else $ranges['5000+']++;
        }

        return $ranges;
    }

    private function getStatusCounts($items)
    {
        return $items->groupBy('status')->map(function ($statusItems) {
            return $statusItems->count();
        });
    }

    private function getTopTradingPartners($wonItems, $soldItems)
    {
        $partners = [];

        foreach ($wonItems as $transaction) {
            if ($transaction->seller) {
                $username = $transaction->seller->username;
                $partners[$username] = [
                    'username' => $username,
                    'purchases_from' => ($partners[$username]['purchases_from'] ?? 0) + 1,
                    'sales_to' => $partners[$username]['sales_to'] ?? 0,
                    'total_volume' => ($partners[$username]['total_volume'] ?? 0) + $transaction->price
                ];
            }
        }

        foreach ($soldItems as $transaction) {
            if ($transaction->buyer) {
                $username = $transaction->buyer->username;
                $partners[$username] = [
                    'username' => $username,
                    'purchases_from' => $partners[$username]['purchases_from'] ?? 0,
                    'sales_to' => ($partners[$username]['sales_to'] ?? 0) + 1,
                    'total_volume' => ($partners[$username]['total_volume'] ?? 0) + $transaction->price
                ];
            }
        }

        return collect($partners)->sortByDesc('total_volume')->take(10);
    }
}
