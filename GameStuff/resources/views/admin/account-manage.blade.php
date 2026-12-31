@php
    $durations = [1 => '1 day', 3 => '3 days', 7 => '1 week', 30 => '1 month', 0 => 'Permanent'];
    $bans = [
        'mute' => ['Global mute', ['Harassment/Abuse', 'Fraud/Scamming', 'Impersonation', 'Inappropriate Content']],
        'trade' => ['Trade ban', ['Abuse', 'Fraudulent Activity']],
    ];
    $ban = fn ($reason, $endsAt) => 'Reason: ' . ($reason ?? 'none') . '. ' . ($endsAt ? 'Ends on ' . $endsAt->format('M j, Y') : 'Permanent') . '.';
@endphp

<x-layout title="User accounts - GameStuff">
    <h1>User accounts</h1>
    <x-notices />

    <form class="history-filter" method="GET" action="{{ route('admin.accounts.index') }}" autocomplete="off">
        <div>
            <label class="filter-label" for="search">Username, email, Steam ID or user ID</label>
            <input type="search" class="filter-input" id="search" name="search" value="{{ $search }}">
        </div>
        @foreach ([
            'status' => ['Status', $status, ['' => 'All', 'active' => 'Active', 'banned' => 'Trade banned', 'muted' => 'Muted']],
            'sort' => ['Sort by', $sort, ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'coins_high' => 'Most coins', 'coins_low' => 'Least coins']],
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
        <button type="submit" class="btn primary" data-busy="Searching...">Search</button>
    </form>

    @if ($users->isEmpty())
        <div class="empty-state">
            <h2>{{ $users->total() ? 'This page does not exist' : 'No accounts found' }}</h2>
            <p>{{ $users->total() ? 'There are fewer pages of accounts.' : 'No account matches your search and filters.' }}</p>
            <a class="btn" href="{{ $users->total() ? $users->url(1) : route('admin.accounts.index') }}">{{ $users->total() ? 'Go to the first page' : 'Show all accounts' }}</a>
        </div>
    @else
        <p class="muted inventory-count">{{ number_format($users->total()) }} {{ Str::plural('account', $users->total()) }}</p>
        <table class="data-table stacked" id="accounts">
            <thead>
                <tr>
                    <th scope="col">User</th>
                    <th scope="col">GSCoins</th>
                    <th scope="col">Bans</th>
                    <th scope="col">Account</th>
                    <th scope="col">Created</th>
                    <th scope="col">Steam ID</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td data-label="User">
                            <div class="trade-item">
                                <span class="icon-btn avatar" aria-hidden="true">{{ Str::upper(Str::substr($user->username, 0, 1)) }}</span>
                                <div>
                                    <strong>{{ $user->username }}</strong> <span class="muted">#{{ $user->id }}</span><br>
                                    {{ $user->email }}
                                </div>
                            </div>
                        </td>
                        <td data-label="GSCoins">
                            <div><x-coin :amount="$user->gs_coins" /><br><span class="muted">{{ number_format($user->locked_gscoins) }} on hold</span></div>
                        </td>
                        <td data-label="Bans">{{ $user->is_muted ? ($user->trade_disabled ? 'Full ban' : 'Muted') : ($user->trade_disabled ? 'Trade ban' : 'Clean') }}</td>
                        <td data-label="Account">{{ $user->account_status ?: 'Active' }}</td>
                        <td data-label="Created">{{ $user->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                        <td data-label="Steam ID">{{ $user->steam_id ?? 'None' }}</td>
                        <td data-label="Actions">
                            <div class="button-row">
                                <button type="button" class="btn" data-dialog="ban" data-user="{{ $user->username }} (#{{ $user->id }})"
                                    data-url="{{ route('admin.accounts.applyBan', $user) }}">Ban</button>
                                <button type="button" class="btn" data-dialog="reverse" data-user="{{ $user->username }} (#{{ $user->id }})"
                                    data-url="{{ route('admin.accounts.reverseBan', $user) }}"
                                    @if ($user->is_muted) data-mute="{{ $ban($user->mute_reason, $user->mute_ends_at) }}" @endif
                                    @if ($user->trade_disabled) data-trade="{{ $ban($user->trade_ban_reason, $user->trade_ban_ends_at) }}" @endif
                                    @disabled(!$user->is_muted && !$user->trade_disabled)>Reverse</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($users->hasPages())
            <nav class="nav-row" aria-label="Pages">
                @if (!$users->onFirstPage())
                    <a class="nav-btn" href="{{ $users->previousPageUrl() }}" rel="prev">Previous</a>
                @endif
                <span class="back-link">Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>
                @if ($users->hasMorePages())
                    <a class="nav-btn" href="{{ $users->nextPageUrl() }}" rel="next">Next</a>
                @endif
            </nav>
        @endif

        <x-modal id="ban" title="Ban user">
            <p id="banUser"></p>
            <form class="stack" id="banForm" method="POST" autocomplete="off">
                @csrf
                @foreach ($bans as $type => [$label, $reasons])
                    <div role="group" aria-label="{{ $label }}">
                        <label class="check"><input type="checkbox" name="ban_types[]" value="{{ $type }}"> {{ $label }}</label>
                        <div class="columns">
                            <div>
                                <label class="filter-label" for="{{ $type }}_reason">Reason</label>
                                <select class="filter-select" id="{{ $type }}_reason" name="{{ $type }}_reason">
                                    @foreach ($reasons as $reason)
                                        <option>{{ $reason }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="filter-label" for="{{ $type }}_duration">Duration</label>
                                <select class="filter-select" id="{{ $type }}_duration" name="{{ $type }}_duration">
                                    @foreach ($durations as $days => $duration)
                                        <option value="{{ $days }}">{{ $duration }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @endforeach
                <p class="form-errors" id="banError" role="alert"></p>
                <div class="modal-buttons">
                    <button type="submit" class="modal-btn primary" data-busy="Applying...">Apply ban</button>
                    <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
                </div>
            </form>
        </x-modal>

        <x-modal id="reverse" title="Reverse ban">
            <p id="reverseUser"></p>
            <form class="stack" id="reverseForm" method="POST" autocomplete="off">
                @csrf
                @foreach ($bans as $type => [$label])
                    <label class="check"><input type="checkbox" name="reverse_types[]" value="{{ $type }}">
                        <span><strong>{{ $label }}</strong><br><span id="{{ $type }}Details"></span></span></label>
                @endforeach
                <p class="form-errors" id="reverseError" role="alert"></p>
                <div class="modal-buttons">
                    <button type="submit" class="modal-btn primary" data-busy="Reversing...">Reverse selected bans</button>
                    <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
                </div>
            </form>
        </x-modal>

        <script>
            const byId = (id) => document.getElementById(id);

            document.querySelectorAll('[data-dialog]').forEach((button) => button.addEventListener('click', () => {
                const { dialog, user, url } = button.dataset;
                byId(`${dialog}User`).textContent = user;
                byId(`${dialog}Error`).textContent = '';
                byId(`${dialog}Form`).action = url;
                byId(`${dialog}Form`).reset(); // no choice made for another user stays
                // Only the bans that this user has
                if (dialog === 'reverse') byId('reverseForm').querySelectorAll('[type=checkbox]').forEach((box) => {
                    const details = button.dataset[box.value];
                    box.disabled = !details;
                    box.closest('label').classList.toggle('hidden', !details);
                    byId(`${box.value}Details`).textContent = details ?? '';
                });
                byId(dialog).showModal();
            }));

            for (const [dialog, question] of [['ban', 'Apply the selected bans?'], ['reverse', 'Reverse the selected bans?']]) {
                byId(`${dialog}Form`).addEventListener('submit', (e) => {
                    const chosen = e.target.querySelector('input:checked');
                    byId(`${dialog}Error`).textContent = chosen ? '' : 'Please select at least one ban.';
                    if (!chosen || !confirm(question)) e.preventDefault();
                });
            }
        </script>
    @endif
    {{-- After the script above: it disables the button of a form that is being sent --}}
    <script src="{{ asset('js/sign-in.js') }}"></script>
</x-layout>
