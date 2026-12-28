<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TopUp;
use Illuminate\Support\Facades\DB;

class AdminTopUpHistoryController extends Controller
{
    /**
     * Display all top-up records for admin (reports view)
     */
    public function reports()
    {
        $topups = TopUp::with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.view-topup-reports', compact('topups'));
    }

    /**
     * Display top-up statistics (analytics view)
     */
    public function stats()
    {
        // Get all top-up records
        $topups = TopUp::select('amount', 'payment_method', 'status', 'created_at')->get();

        // Basic summary metrics
        $totalTopUps = $topups->count();
        $totalAmount = $topups->sum('amount');
        $avgAmount = $topups->avg('amount');

        // Count distinct payment methods
        $paymentMethods = $topups->groupBy('payment_method')->map->count();

        // Status distribution (e.g., pending, completed, failed)
        $statusCounts = $topups->groupBy('status')->map->count();

        // Line chart (Top-Up volume over last 30 days)
        $chartData = [];
        $chartLabels = [];

        $last30Days = now()->subDays(29)->startOfDay();
        $topupsByDate = $topups
            ->where('created_at', '>=', $last30Days)
            ->groupBy(function ($item) {
                return $item->created_at->format('Y-m-d');
            })
            ->map(function ($group) {
                return $group->sum('amount');
            });

        // Fill in missing days with 0
        for ($i = 0; $i < 30; $i++) {
            $date = $last30Days->copy()->addDays($i)->format('Y-m-d');
            $chartLabels[] = $date;
            $chartData[] = $topupsByDate[$date] ?? 0;
        }

        return view('admin.view-topup-stats', compact(
            'totalTopUps',
            'totalAmount',
            'avgAmount',
            'paymentMethods',
            'statusCounts',
            'chartLabels',
            'chartData'
        ));
    }
}
