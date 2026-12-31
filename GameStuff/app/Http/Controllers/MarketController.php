<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MarketTransaction;
use App\Models\MarketItem; // Add this import
use App\Models\User; // Add this import
use Illuminate\Support\Facades\Log; 

class MarketController extends Controller
{
    public function showHistory(Request $request)
    {
        $user = auth()->user();
        $filter = $request->get('filter', 'all');
        
        $transactions = MarketTransaction::where(function($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->whereIn('status', ['completed', 'pending']) // only completed and pending
            ->with(['item', 'buyer', 'seller'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Apply game filter if needed
        if ($filter !== 'all') {
            $gameId = $filter === 'cs2' ? 730 : 570;
            $transactions = $transactions->filter(function($transaction) use ($gameId) {
                return $transaction->item && $transaction->item->appid == $gameId;
            });
        }

        return view('user.market-history', compact('transactions', 'filter'));
    }

    public function showStatistics()
    {
        $user = auth()->user();

        // Eager load item, buyer, seller
        $transactions = MarketTransaction::with(['item', 'buyer', 'seller'])
            ->where(function($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->where('status', 'completed')
            ->orderBy('created_at', 'desc')
            ->get();

        $purchasedItems = $transactions->where('buyer_id', $user->id);
        $soldItems = $transactions->where('seller_id', $user->id);

        // Calculate detailed statistics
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

        // 🔥 Debug logging
            foreach ($transactions as $tx) {
                \Log::info('TX ID: '.$tx->id.' Item ID: '.$tx->market_item_id.' AppID: '.($tx->item->appid ?? 'NULL'));
            }

        return view('user.market-statistics', compact('stats', 'transactions'));
    }

    private function getMonthlyData($items)
    {
        return $items->groupBy(function($item) {
            return $item->created_at->format('Y-m');
        })->map(function($monthItems) {
            return [
                'count' => $monthItems->count(),
                'total' => $monthItems->sum('price'),
                'avg' => $monthItems->avg('price') ?? 0
            ];
        });
    }

    private function mapAppIdToName(int $appid): string
    {
        return match($appid) {
            730 => 'Counter-Strike 2',
            570 => 'Dota 2',
            default => 'Unknown game', // fallback if other appids appear
        };
    }

    private function getGameDistribution($transactions)
    {
        $distribution = [];

        foreach ($transactions as $tx) {
            $item = $tx->item;
            $appid = $item->appid ?? null;

            // Skip orphaned or invalid appids
            if (!$item || !$appid || !in_array((int)$appid, [570, 730])) {
                continue;
            }

            $distribution[(int)$appid] = ($distribution[(int)$appid] ?? 0) + 1;
        }

        return collect($distribution)->sortDesc(); // don't reindex
    }

    private function getPriceRanges($items)
    {
        $ranges = [
            '0-100' => 0,
            '101-500' => 0,
            '501-1000' => 0,
            '1001-5000' => 0,
            '5000+' => 0
        ];

        foreach ($items as $item) {
            $price = $item->price;
            if ($price <= 100) {
                $ranges['0-100']++;
            } elseif ($price <= 500) {
                $ranges['101-500']++;
            } elseif ($price <= 1000) {
                $ranges['501-1000']++;
            } elseif ($price <= 5000) {
                $ranges['1001-5000']++;
            } else {
                $ranges['5000+']++;
            }
        }

        return $ranges;
    }

    // Helper method to get transaction status counts
    private function getStatusCounts($items)
    {
        return $items->groupBy('status')->map(function($statusItems) {
            return $statusItems->count();
        });
    }

    // Method to get top trading partners
    private function getTopTradingPartners($purchasedItems, $soldItems)
    {
        $partners = [];
        
        // For purchased items (sellers)
        foreach ($purchasedItems as $transaction) {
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
        
        // For sold items (buyers)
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