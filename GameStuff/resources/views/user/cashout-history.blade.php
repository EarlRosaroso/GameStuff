<x-layout title="Cash-out history - GameStuff">
    <div class="listing-header">
        <h1>Cash-out history</h1>
        @if ($cashouts->isNotEmpty())
            <a href="{{ route('cashout.create') }}" class="btn">New cash-out</a>
        @endif
    </div>

    @if ($cashouts->isEmpty())
        <div class="empty-state">
            <h2>No cash-out history</h2>
            <p>You haven't requested a cash-out yet.</p>
            <a href="{{ route('cashout.create') }}" class="btn primary">Cash out</a>
        </div>
    @else
        <div class="totals">
            @foreach (['pending', 'completed', 'rejected'] as $status)
                <div>
                    <span class="muted">{{ ucfirst($status) }}</span>
                    <strong class="stat-value">{{ number_format($cashouts->where('status', $status)->count()) }}</strong>
                    PHP {{ number_format($cashouts->where('status', $status)->sum('amount'), 2) }}
                </div>
            @endforeach
        </div>

        <div class="history-filter">
            <p class="muted" id="requestCount" role="status">{{ $cashouts->count() }} {{ Str::plural('request', $cashouts->count()) }}</p>
            <div>
                <label class="filter-label" for="filter">Filter by status</label>
                <select id="filter" class="filter-select" autocomplete="off">
                    <option value="all">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="completed">Completed</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
        </div>
        <table class="data-table stacked" id="requests">
            <thead>
                <tr>
                    <th scope="col">GCash number</th>
                    <th scope="col">Amount</th>
                    <th scope="col">Status</th>
                    <th scope="col">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cashouts as $cashout)
                    <tr data-status="{{ $cashout->status }}">
                        <td data-label="GCash number">{{ $cashout->gcash_number }}</td>
                        <td data-label="Amount">PHP {{ number_format($cashout->amount, 2) }}</td>
                        <td data-label="Status">
                            <div>
                                {{ ucfirst($cashout->status) }}
                                @if ($cashout->decisionNote())
                                    <p class="muted">{{ $cashout->decisionNote() }}</p>
                                @endif
                            </div>
                        </td>
                        <td data-label="Date">{{ $cashout->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="empty-state hidden" id="noMatch">No cash-out requests with this status.</p>

        <script>
            document.getElementById('filter').addEventListener('change', e => {
                let count = 0;
                document.querySelectorAll('#requests [data-status]').forEach(row => {
                    const show = e.target.value === 'all' || row.dataset.status === e.target.value;
                    row.classList.toggle('hidden', !show);
                    count += show;
                });
                document.getElementById('requestCount').textContent = `${count} ${count === 1 ? 'request' : 'requests'}`;
                document.getElementById('requests').classList.toggle('hidden', count === 0);
                document.getElementById('noMatch').classList.toggle('hidden', count > 0);
            });
        </script>
    @endif
</x-layout>
