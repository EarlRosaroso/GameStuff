@php
    $completed = $topups->whereIn('status', ['success', 'completed']);
    $pending = $topups->where('status', 'pending')->count();
@endphp

<x-layout title="Top-up history - GameStuff">
    <h1>Top-up history</h1>

    @if ($topups->isEmpty())
        <div class="empty-state">
            <h2>No top-up history</h2>
            <p>You haven't made any top-ups yet.</p>
            <a href="{{ route('topup.page') }}" class="btn primary">Top up</a>
        </div>
    @else
        <div class="totals">
            <div>
                <span class="muted">Completed top-ups</span>
                <strong class="stat-value">{{ number_format($completed->count()) }}</strong>
                PHP {{ number_format($completed->sum('amount'), 2) }} paid
            </div>
            <div>
                <span class="muted">GSCoins received</span>
                <strong class="stat-value"><x-coin :amount="$completed->sum('gs_coins')" /></strong>
                Average top-up: PHP {{ number_format($completed->avg('amount') ?? 0, 2) }}
            </div>
            <div>
                <span class="muted">Not completed</span>
                <strong class="stat-value">{{ number_format($topups->count() - $completed->count()) }}</strong>
                {{ number_format($pending) }} pending, {{ number_format($topups->count() - $completed->count() - $pending) }} failed
            </div>
        </div>
        <p class="muted">The amounts and GSCoins count completed top-ups only.</p>

        <table class="data-table stacked">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Amount</th>
                    <th scope="col">GSCoins</th>
                    <th scope="col">Payment method</th>
                    <th scope="col">Status</th>
                    <th scope="col">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($topups as $topup)
                    <tr data-status="{{ $topup->status }}">
                        <td data-label="ID">#{{ $topup->id }}</td>
                        <td data-label="Amount">PHP {{ number_format($topup->amount, 2) }}</td>
                        <td data-label="GSCoins"><x-coin :amount="$topup->gs_coins ?? 0" /></td>
                        <td data-label="Payment method">{{ ['gcash' => 'GCash', 'paypal' => 'PayPal'][strtolower($topup->payment_method)] ?? ucfirst($topup->payment_method) }}</td>
                        <td data-label="Status">{{ ['success' => 'Completed', 'completed' => 'Completed', 'pending' => 'Pending'][$topup->status] ?? 'Failed' }}</td>
                        <td data-label="Date">{{ $topup->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layout>
