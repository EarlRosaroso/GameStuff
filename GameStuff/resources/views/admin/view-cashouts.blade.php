<x-layout title="Cash-out requests - GameStuff">
    <h1>Cash-out requests</h1>
    <x-notices />

    @if ($requests->isEmpty())
        <div class="empty-state">
            <h2>No cash-out requests</h2>
            <p>There are no cash-out requests right now.</p>
        </div>
    @else
        <div class="totals">
            <div><span class="muted">All requests</span> <strong class="stat-value">{{ number_format($requests->count()) }}</strong></div>
            @foreach (['pending', 'completed', 'rejected'] as $status)
                <div><span class="muted">{{ ucfirst($status) }}</span> <strong class="stat-value">{{ number_format($requests->where('status', $status)->count()) }}</strong></div>
            @endforeach
        </div>

        <div class="history-filter">
            <div>
                <label class="filter-label" for="status">Status</label>
                <select class="filter-select" id="status" autocomplete="off">
                    <option value="">All</option>
                    <option value="pending">Pending</option>
                    <option value="completed">Completed</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
        </div>

        <table class="data-table stacked" id="cashouts">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">User</th>
                    <th scope="col">GCash number</th>
                    <th scope="col">Amount</th>
                    <th scope="col">Status</th>
                    <th scope="col">Date</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($requests as $cashout)
                    @php
                        $amount = 'PHP ' . number_format($cashout->amount, 2);
                        $username = $cashout->user?->username ?? 'Unknown';
                        $user = "{$username} (#{$cashout->user_id})";
                    @endphp
                    <tr data-status="{{ $cashout->status }}">
                        <td data-label="ID">#{{ $cashout->id }}</td>
                        <td data-label="User">
                            <div><strong>{{ $username }}</strong> <span class="muted">#{{ $cashout->user_id }}</span></div>
                        </td>
                        <td data-label="GCash number">{{ $cashout->gcash_number }}</td>
                        <td data-label="Amount">{{ $amount }}</td>
                        <td data-label="Status">{{ ucfirst($cashout->status) }}</td>
                        <td data-label="Date">{{ $cashout->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                        <td data-label="Actions">
                            @if ($cashout->status === 'pending')
                                <div class="stack">
                                    {{-- The name comes last, so that it cannot pass for the amount or the number --}}
                                    @foreach ([
                                        'completed' => ['Approve', 'Approving...', "Approve cash-out #{$cashout->id} of {$amount} to GCash number {$cashout->gcash_number}, for {$user}?"],
                                        'rejected' => ['Reject', 'Rejecting...', "Reject cash-out #{$cashout->id} of {$amount} and return the coins to {$user}?"],
                                    ] as $status => [$label, $busy, $question])
                                        <form action="{{ route('admin.cashout.update', $cashout->id) }}" method="POST" class="stack" data-confirm="{{ $question }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="{{ $status }}">
                                            <div>
                                                @if ($status === 'completed')
                                                    <label class="filter-label" for="reference{{ $cashout->id }}">GCash reference (optional)</label>
                                                    <input type="text" class="filter-input" id="reference{{ $cashout->id }}" name="gcash_reference" maxlength="50" autocomplete="off">
                                                @else
                                                    <label class="filter-label" for="reason{{ $cashout->id }}">Reason</label>
                                                    <input type="text" class="filter-input" id="reason{{ $cashout->id }}" name="reject_reason" maxlength="500" autocomplete="off" required>
                                                @endif
                                            </div>
                                            <button type="submit" class="btn" data-busy="{{ $busy }}">{{ $label }}</button>
                                        </form>
                                    @endforeach
                                </div>
                            @elseif ($cashout->decisionNote())
                                <p>{{ $cashout->decisionNote() }}</p>
                            @else
                                No actions
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div role="status"><p class="empty-state hidden" id="noMatches">No cash-out requests with this status.</p></div>

        <script>
            document.getElementById('status').addEventListener('change', ({ target }) => {
                let shown = 0;
                document.querySelectorAll('#cashouts tbody tr').forEach((row) => {
                    const show = !target.value || row.dataset.status === target.value;
                    row.classList.toggle('hidden', !show);
                    shown += show;
                });
                document.getElementById('cashouts').classList.toggle('hidden', !shown);
                document.getElementById('noMatches').classList.toggle('hidden', shown > 0);
            });

            document.querySelectorAll('[data-confirm]').forEach((form) => form.addEventListener('submit', (e) => {
                if (!confirm(form.dataset.confirm)) e.preventDefault();
            }));
        </script>
        {{-- After the script above: it disables the button of a form that is being sent --}}
        <script src="{{ asset('js/sign-in.js') }}"></script>
    @endif
</x-layout>
