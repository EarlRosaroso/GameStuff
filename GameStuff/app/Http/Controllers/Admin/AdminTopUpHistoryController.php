<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TopUp;

class AdminTopUpHistoryController extends Controller
{
    // What the pages show for each status: everything unknown counts as failed
    private const STATE = "CASE WHEN status IN ('success', 'completed') THEN 'completed' WHEN status = 'pending' THEN 'pending' ELSE 'failed' END";

    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'amount_high' => ['amount', 'desc'],
        'amount_low' => ['amount', 'asc'],
    ];

    /**
     * Display all top-up records for admin (reports view)
     */
    public function reports(Request $request)
    {
        // The address can hold anything, also arrays
        $input = array_filter($request->only('status', 'sort'), 'is_string');
        $status = in_array($input['status'] ?? '', ['completed', 'pending', 'failed'], true) ? $input['status'] : '';
        $sort = isset(self::SORTS[$input['sort'] ?? '']) ? $input['sort'] : 'newest';
        [$column, $direction] = self::SORTS[$sort];

        $topups = TopUp::with('user')
            ->select('*')->selectRaw(self::STATE . ' AS state')
            ->when($status, fn ($query) => $query->whereRaw(self::STATE . ' = ?', [$status]))
            ->orderBy($column, $direction)
            ->orderBy('id', $direction)
            ->paginate(20)
            ->withQueryString();
        $groups = $this->groups();

        return view('admin.view-topup-reports', compact('topups', 'groups', 'status', 'sort'));
    }

    /**
     * Display top-up statistics (analytics view)
     */
    public function stats()
    {
        $groups = $this->groups();
        $statuses = collect(['completed', 'pending', 'failed'])
            ->mapWithKeys(fn ($state) => [ucfirst($state) => $groups->get($state)->count ?? 0]);

        $methods = TopUp::selectRaw('payment_method, COUNT(*) AS count')->groupBy('payment_method')->orderByDesc('count')->get()
            ->mapWithKeys(fn ($topup) => [$topup->methodLabel() => $topup->count]);

        $start = now()->subDays(29)->startOfDay();
        $amounts = TopUp::whereRaw(self::STATE . " = 'completed'")->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) AS day, SUM(amount) AS total')->groupBy('day')->pluck('total', 'day');
        // Days without top-ups count too
        $days = collect(range(0, 29))->map(fn ($day) => $start->copy()->addDays($day))
            ->mapWithKeys(fn ($day) => [$day->format('M j') => (float) ($amounts[$day->toDateString()] ?? 0)]);

        return view('admin.view-topup-stats', compact('groups', 'statuses', 'methods', 'days'));
    }

    private function groups()
    {
        return TopUp::toBase()->selectRaw(self::STATE . ' AS state, COUNT(*) AS count, SUM(amount) AS amount, SUM(gs_coins) AS coins')
            ->groupBy('state')->get()->keyBy('state');
    }
}
