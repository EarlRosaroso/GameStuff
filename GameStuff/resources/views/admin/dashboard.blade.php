<x-layout title="Admin dashboard - GameStuff">
    <x-notices />
    <header class="balance calm stack">
        <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Zm-3 9 2 2 4-4"/></svg>
        <h1>Welcome, {{ Str::limit(auth()->user()->username, 60) }}</h1>
        <p>You are signed in as an administrator. There {{ $openReports === 1 ? 'is' : 'are' }}
            <strong>{{ number_format($openReports) }}</strong> open {{ Str::plural('report', $openReports) }}.</p>
        <div class="button-row">
            <a href="{{ route('admin.reports') }}" class="btn">View reports</a>
        </div>
    </header>

    <div class="totals">
        <div>
            <span class="muted">Pending cash-outs</span>
            <strong class="stat-value">{{ number_format($pendingCashOuts->count) }}</strong>
            PHP {{ number_format($pendingCashOuts->total, 2) }} in total. <a href="{{ route('admin.cashouts') }}">View cash-outs</a>
        </div>
        <div>
            <span class="muted">New users</span>
            <strong class="stat-value">{{ number_format($newUsers) }}</strong>
            In the last 7 days
        </div>
        <div>
            <span class="muted">Completed top-ups</span>
            <strong class="stat-value">{{ number_format($newTopUps->count) }}</strong>
            PHP {{ number_format($newTopUps->total, 2) }} in the last 7 days
        </div>
    </div>

    <div class="features-grid areas">
        @foreach (collect(config('admin-menu'))->flatten(1)->filter(fn ($entry) => isset($entry[4])) as [$label, $route, $icon, , $text])
            <a href="{{ route($route) }}" class="panel">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                <h2>{{ $label }}</h2>
                <p class="muted">{{ $text }}</p>
            </a>
        @endforeach
    </div>

    <script src="{{ config('services.chat.url') }}/socket.io/socket.io.js"></script>
    <x-chat-socket />
    <script>
        // Without the chat server there is no io, and only the live updates are missing
        if (window.io) {
            connectChat().on('notification:new', ({ type }) => {
                if (['user_report', 'cashout_request'].includes(type)) loadNotifications(); // the bell in the top bar
            });
        }
    </script>
</x-layout>
