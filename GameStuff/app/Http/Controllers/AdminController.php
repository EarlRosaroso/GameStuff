<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\AdminTopUpHistoryController;
use App\Models\CashOutRequest;
use App\Models\Report;
use App\Models\TopUp;
use App\Models\User;

class AdminController extends Controller
{
    public function index()
    {
        $sums = 'COUNT(*) AS count, COALESCE(SUM(amount), 0) AS total';
        $weekAgo = now()->subDays(7);

        return view('admin.dashboard', [
            'openReports' => Report::where('status', 0)->count(),
            'pendingCashOuts' => CashOutRequest::toBase()->selectRaw($sums)->where('status', 'pending')->first(),
            'newUsers' => User::where('created_at', '>=', $weekAgo)->count(),
            'newTopUps' => TopUp::toBase()->selectRaw($sums)->where('created_at', '>=', $weekAgo)
                ->whereRaw(AdminTopUpHistoryController::STATE . " = 'completed'")->first(),
        ]);
    }
}
