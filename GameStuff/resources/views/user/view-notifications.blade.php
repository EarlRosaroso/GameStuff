@php
    $isAdmin = (bool) auth()->user()->is_admin;
    $notifications = $notifications->filter(fn ($n) => in_array($n->type, \App\Models\Notification::ADMIN_TYPES, true) === $isAdmin);

    // The button, and the texts for when it finds nothing
    $filters = [
        'all' => ['All', 'No notifications', $isAdmin
            ? "You're all caught up! No new user reports or cash-out requests right now."
            : "You're all caught up! Notifications about your trades, messages, and auctions will appear here."],
        'unread' => ['Unread', 'No unread notifications', 'You have read all notifications.'],
    ] + ($isAdmin ? [
        'user_report' => ['User reports', 'No user reports', 'There are no user reports to review.'],
        'cashout_request' => ['Cash-outs', 'No cash-out requests', 'There are no cash-out requests to review.'],
    ] : [
        'message' => ['Messages', 'No message notifications', 'You have no message notifications right now.'],
        'purchase' => ['Purchases', 'No purchase notifications', 'There are no purchase notifications to show.'],
        'auction' => ['Auctions', 'No auction notifications', 'There are no auction-related notifications right now.'],
    ]);

    $bell = 'M6 17V11a6 6 0 0 1 12 0v6l1.5 1h-15L6 17Zm4 4h4';
    $clock = 'M12 7v5l3 2M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z';
    $bag = 'M4 9h16l-1 11H5L4 9Zm4 0V7a4 4 0 0 1 8 0v2';
@endphp

<x-layout title="Notifications - GameStuff">
    <x-slot:head>
        <meta name="csrf-token" content="{{ csrf_token() }}">
    </x-slot:head>

    <div class="listing-header">
        <div>
            <h1>Notifications</h1>
            <p class="muted">{{ $isAdmin ? 'New user reports and cash-out requests' : 'Stay updated with your GameStuff activities' }}</p>
        </div>
        <button type="button" class="btn" id="markAllBtn">Mark all as read</button>
    </div>

    <div class="nav-row" role="group" aria-label="Show">
        @foreach ($filters as $filter => [$label, $title, $text])
            <button type="button" class="nav-btn" data-filter="{{ $filter }}" data-title="{{ $title }}" data-text="{{ $text }}"
                @if ($loop->first) aria-current="true" @endif>{{ $label }}</button>
        @endforeach
    </div>

    <p class="form-errors" id="readError" role="alert"></p>

    <ul class="news">
        @foreach ($notifications as $n)
            @php
                $data = is_array($n->data) ? $n->data : (json_decode($n->data ?? '', true) ?? []);
                $wonItem = $data['item_id'] ?? $data['id'] ?? null;
                $auctionItem = fn () => route('user.view-auction-item', [
                    'appid' => $data['appid'] ?? '#',
                    'classid' => $data['classid'] ?? '#',
                    'instanceid' => $data['instanceid'] ?? '#',
                    'assetid' => $data['steam_asset_id'] ?? '#',
                ]);
                [$label, $link, $icon] = match ($n->type) {
                    'message' => ['Message', isset($data['from_id']) ? route('user.message', $data['from_id']) : '#', 'M4 5h16v11H9l-5 4V5Z'],
                    'purchase' => ['Purchase', route('user.market-history'), $bag],
                    'auction_bid' => ['New bid', $auctionItem(), $clock],
                    'auction_outbid' => ['Outbid', $auctionItem(), $clock],
                    'auction_won' => ['Auction won', $wonItem ? route('auction.receive', ['id' => $wonItem]) : route('user.auction-history'),
                        'M8 4h8v6a4 4 0 0 1-8 0V4Zm0 2H4v1a4 4 0 0 0 4 4m8-5h4v1a4 4 0 0 1-4 4m-4 3v5m-4 1h8'],
                    'auction_lost' => ['Auction lost', route('user.auction-history'), $clock],
                    'auction_closed' => ['Auction closed', route('user.auction-history'), $clock],
                    'auction_end', 'auction_end_seller' => ['Auction ended', route('user.auction-history'), $clock],
                    'auction_purchase' => ['Auction purchase', route('user.auction-history'), $bag],
                    'auction_cancelled' => ['Auction taken down', $wonItem ? route('auction.show', $wonItem) : route('user.auction-history'), $clock],
                    'listing_taken_down' => ['Listing taken down', route(($data['listing'] ?? null) === 'auction' ? 'user.auction-listings' : 'user.market-listings'), $bag],
                    'user_report' => ['User report', route('admin.reports'), 'M6 21V4h12l-3 4 3 4H6'],
                    'report_closed' => ['Report closed', route('reports.index'), 'M6 21V4h12l-3 4 3 4H6'],
                    'cashout' => ['Cash-out', route('cashout.history'), 'M12 15V4m-4 4 4-4 4 4M4 20h16'],
                    'cashout_request' => ['Cash-out request', route('admin.cashouts'), 'M12 15V4m-4 4 4-4 4 4M4 20h16'],
                    default => [Str::ucfirst(str_replace('_', ' ', $n->type)), '#', $bell],
                };
            @endphp
            <li @class(['news-item', 'unread' => !$n->is_read]) data-type="{{ $n->type }}" data-id="{{ $n->id }}">
                <a class="seller" href="{{ $link }}">
                    <span class="icon-btn avatar" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg></span>
                    <div>
                        <strong>{{ $label }}</strong>
                        @unless ($n->is_read)
                            <span class="tag">New</span>
                        @endunless
                        <p>{{ $data['message'] ?? 'Notification' }}</p>
                        <p class="muted">{{ $n->created_at?->diffForHumans() }} · {{ $n->created_at?->format('M j, Y g:i A') }}</p>
                    </div>
                </a>
                @unless ($n->is_read)
                    <button type="button" class="btn">Mark as read</button>
                @endunless
            </li>
        @endforeach
    </ul>

    <div role="status">
        <div @class(['empty-state', 'hidden' => $notifications->isNotEmpty()]) id="emptyState">
            <h2 id="emptyTitle">{{ $filters['all'][1] }}</h2>
            <p id="emptyText">{{ $filters['all'][2] }}</p>
        </div>
    </div>

    <script>
        const items = [...document.querySelectorAll('.news-item')];
        const filterButtons = document.querySelectorAll('[data-filter]');
        const readError = document.getElementById('readError');

        async function markRead(url, read) {
            readError.textContent = '';
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    keepalive: true, // a click on the link also leaves the page
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                if (!res.ok) throw new Error(`Status ${res.status}`);
            } catch (err) {
                console.error('Failed to mark as read:', err);
                readError.textContent = 'Could not mark as read. Reload the page and try again.';
                return;
            }
            read.filter(item => item.classList.contains('unread')).forEach(item => {
                const button = item.querySelector('.btn');
                if (document.activeElement === button) item.querySelector('a').focus();
                button.remove();
                item.querySelector('.tag').remove();
                item.classList.remove('unread');
            });
            loadNotifications(); // the bell in the top bar
        }

        items.forEach(item => {
            const read = () => {
                if (item.classList.contains('unread')) markRead(`/notifications/read/${item.dataset.id}`, [item]);
            };
            item.querySelector('a').addEventListener('click', read);
            item.querySelector('.btn')?.addEventListener('click', read);
        });

        document.getElementById('markAllBtn').addEventListener('click', () => {
            if (confirm('Mark all notifications as read?')) markRead('/notifications/mark-all-read', items);
        });

        filterButtons.forEach(button => button.addEventListener('click', () => {
            filterButtons.forEach(other => other.removeAttribute('aria-current'));
            button.setAttribute('aria-current', 'true');

            const { filter, title, text } = button.dataset;
            const shown = items.filter(item => {
                const show = filter === 'all' || item.dataset.type === filter
                    || (filter === 'unread' && item.classList.contains('unread'))
                    || (filter === 'auction' && item.dataset.type.startsWith('auction_'));
                item.classList.toggle('hidden', !show);
                return show;
            });
            document.getElementById('emptyState').classList.toggle('hidden', shown.length > 0);
            document.getElementById('emptyTitle').textContent = title;
            document.getElementById('emptyText').textContent = text;
        }));
    </script>
</x-layout>
