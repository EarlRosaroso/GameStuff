<x-layout title="Top-up reports - GameStuff">
    <h1>Top-up reports</h1>

    <x-topup-totals :groups="$groups" />
    <p class="muted">These totals do not follow the filter. The amount, average and GSCoins count completed top-ups only.</p>

    <form class="history-filter" method="GET" action="{{ route('admin.view.topup.reports') }}" autocomplete="off">
        @foreach ([
            'status' => ['Status', $status, ['' => 'All', 'completed' => 'Completed', 'pending' => 'Pending', 'failed' => 'Failed']],
            'sort' => ['Sort by', $sort, ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'amount_high' => 'Highest amount', 'amount_low' => 'Lowest amount']],
        ] as $name => [$label, $chosen, $options])
            <div>
                <label class="filter-label" for="{{ $name }}">{{ $label }}</label>
                <select class="filter-select" id="{{ $name }}" name="{{ $name }}">
                    @foreach ($options as $value => $text)
                        <option value="{{ $value }}" @selected($chosen === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <button type="submit" class="btn primary" data-busy="Loading...">Apply</button>
    </form>

    @if ($topups->isEmpty())
        <div class="empty-state">
            <h2>{{ $topups->total() ? 'This page does not exist' : 'No top-ups found' }}</h2>
            <p>{{ $topups->total() ? 'There are fewer pages of top-ups.' : 'There are no top-ups with this status.' }}</p>
            <a class="btn" href="{{ $topups->total() ? $topups->url(1) : route('admin.view.topup.reports') }}">{{ $topups->total() ? 'Go to the first page' : 'Show all top-ups' }}</a>
        </div>
    @else
        <p class="muted inventory-count">{{ number_format($topups->total()) }} {{ Str::plural('top-up', $topups->total()) }}</p>
        <table class="data-table stacked" id="topups">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">User</th>
                    <th scope="col">Amount</th>
                    <th scope="col">GSCoins</th>
                    <th scope="col">Status</th>
                    <th scope="col">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($topups as $topup)
                    <tr data-status="{{ $topup->state }}">
                        <td data-label="ID">#{{ $topup->id }}</td>
                        <td data-label="User">
                            <div><strong>{{ $topup->user?->username ?? 'Unknown' }}</strong> <span class="muted">#{{ $topup->user_id }}</span></div>
                        </td>
                        <td data-label="Amount">PHP {{ number_format($topup->amount, 2) }}</td>
                        <td data-label="GSCoins"><x-coin :amount="$topup->gs_coins" /></td>
                        <td data-label="Status">{{ ucfirst($topup->state) }}</td>
                        <td data-label="Date">{{ $topup->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <x-page-links :pages="$topups" />
    @endif
    <script src="{{ asset('js/sign-in.js') }}"></script>
</x-layout>
