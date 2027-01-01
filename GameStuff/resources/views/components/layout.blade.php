{{-- search: true for a search box with a script, or the id of the form that the box belongs to --}}
@props(['title', 'search' => false, 'query' => ''])

@php
    $user = auth()->user();

    // Label, route, icon and, for the sections of the market page, the hash
    $menu = $user?->is_admin ? config('admin-menu') : [
        'Buy' => [
            ['Market', 'user.dashboard', 'M4 9h16l-1 11H5L4 9Zm4 0V7a4 4 0 0 1 8 0v2', '#listed'],
            ['Auctions', 'user.dashboard', 'M12 7v5l3 2M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z', '#auction'],
            ['Popular hero items', 'user.dashboard', 'm12 4 2.4 5 5.6.7-4.1 3.8 1 5.5-4.9-2.7L7.1 19l1-5.5L4 9.7 9.6 9 12 4Z', '#recommended'],
            ['Watchlist', 'watchlist', 'M6 4h12v16l-6-4-6 4V4Z'],
        ],
        'Sell' => [
            ['My listings', 'user.market-listings', 'M4 4h8l8 8-8 8-8-8V4Zm4 4h.01'],
            ['My auctions', 'user.auction-listings', 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01'],
        ],
        'Money' => [
            ['Wallet', 'topup.page', 'M4 7h15v12H4V7Zm0 0 11-3v3M15 13h.01'],
            ['Top-up history', 'user.topup.history', 'M4 12a8 8 0 1 0 2.5-5.8L4 8.5M4 4v4.5h4.5M12 8v4l3 2'],
            ['Cash out', 'cashout.create', 'M12 15V4m-4 4 4-4 4 4M4 20h16'],
        ],
        'History' => [
            ['Market history', 'user.market-history', 'M5 20V11M12 20V4M19 20v-6'],
            ['Auction history', 'user.auction-history', 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6'],
        ],
        'Account' => [
            ['Messages', 'user.messages', 'M4 5h16v11H9l-5 4V5Z'],
            ['Profile', 'user.profile', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9c0-4 3-6 7-6s7 2 7 6'],
            ['Reports', 'reports.index', 'M6 21V4h12l-3 4 3 4H6'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    {{ $head ?? '' }}
</head>
<body>
<div @class(['app', 'app-guest' => !$user])>
    @auth
        <nav class="side-nav" aria-label="Main menu">
            <x-brand :href="route($user->is_admin ? 'admin.dashboard' : 'user.dashboard')" />
            <button type="button" class="icon-btn menu-btn" id="menuBtn" aria-label="Menu" aria-expanded="false" aria-controls="sideMenu">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <div class="side-menu" id="sideMenu">
                @foreach ($menu as $group => $entries)
                    <div class="menu-group" role="group" aria-label="{{ $group }}">
                        <p class="menu-label">{{ $group }}</p>
                        @foreach ($entries as $entry)
                            @php
                                [$label, $route, $icon] = $entry;
                                $hash = $entry[3] ?? '';
                            @endphp
                            <a href="{{ route($route) . $hash }}" class="menu-item"
                                @if (request()->routeIs($route) && in_array($hash, ['', '#listed']) || $route === 'admin.dashboard' && request()->is('admin')) aria-current="page" @endif>
                                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                @endforeach
                @unless ($user->is_admin)
                    <a href="{{ route('steam.inventory') }}" class="btn primary"
                        @if (request()->routeIs('steam.inventory')) aria-current="page" @endif
                        @if (!$user->steam_id) onclick="showSteamLoginModal(); return false" @endif>
                        <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        List an item
                    </a>
                @endunless
            </div>
        </nav>
    @endauth

    <div class="page">
        <header class="topbar">
            @guest
                <x-brand :href="route('home')" />
            @endguest
            @if ($search)
                <div class="search-container">
                    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M11 5a6 6 0 1 0 0 12 6 6 0 0 0 0-12Zm4.5 10.5L20 20"/></svg>
                    <input type="text" class="search-box" id="searchBox" aria-label="Search items" placeholder="Search items, then press Enter"
                        maxlength="255" autocomplete="off" value="{{ $query }}" @if (is_string($search)) name="search" form="{{ $search }}" @endif>
                    @if ($search === true)
                        <div class="search-results" id="searchResults"></div>
                    @endif
                </div>
            @endif

            <div class="topbar-actions">
                @guest
                    <a href="{{ route('register') }}" class="btn primary">Join now</a>
                    <a href="{{ route('login') }}" class="btn">Sign in</a>
                @else
                    @unless ($user->is_admin)
                        <a href="{{ route('topup.page') }}" class="wallet">
                            <x-coin />
                            <span>
                                <strong>{{ number_format($user->gs_coins ?? 0) }}</strong> <span class="visually-hidden">GSCoins</span>
                                <span class="muted" title="Coins held for bids, purchases and cash-outs">{{ number_format($user->locked_gscoins ?? 0) }} on hold</span>
                            </span>
                            <span class="wallet-add">
                                <svg class="icon" role="img" aria-label="Top up" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                            </span>
                        </a>
                    @endunless

                    @php $unread = \App\Models\Message::where('receiver_id', $user->id)->whereNull('seen_at')->count(); @endphp
                    <div class="notification-container">
                        <a href="{{ route('user.messages') }}" class="icon-btn" aria-label="Messages{{ $unread ? ", $unread unread" : '' }}">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4V5Z"/></svg>
                        </a>
                        @if ($unread)
                            <span class="notification-badge" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
                        @endif
                    </div>

                    <div class="notification-container">
                        <button type="button" class="icon-btn" id="messagesDropdownBtn" aria-label="Notifications">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 1h-15L6 17Zm4 4h4"/></svg>
                        </button>
                        <span class="notification-badge hidden" id="notif-count">0</span>
                        <div class="notification-dropdown" id="notif-list">
                            <div class="notification-header">
                                <a href="{{ route('user.notifications') }}">All notifications</a>
                                <button type="button" class="mark-all-read" id="markAllRead">Mark all as read</button>
                            </div>
                            <div class="notification-list">
                                <div class="no-notifications">Loading notifications...</div>
                            </div>
                        </div>
                    </div>

                    <div class="profile-container">
                        <x-avatar :user="$user" tag="button" type="button" class="icon-btn" id="profileDropdownBtn" aria-label="Your profile" />
                        <div class="profile-dropdown" id="profileDropdown">
                            @unless ($user->is_admin)
                                <a href="{{ route('user.profile') }}" class="profile-dropdown-item">View profile</a>
                            @endunless
                            <button type="button" class="profile-dropdown-item" id="profileLogoutBtn">Log out</button>
                        </div>
                    </div>
                @endguest
            </div>
        </header>

        @auth
            <div id="logoutModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="logoutTitle">
                <div class="modal-content">
                    <h2 id="logoutTitle">Log out?</h2>
                    <p>Are you sure you want to log out of your account?</p>
                    <div class="modal-buttons">
                        <button type="button" class="modal-btn primary" onclick="confirmLogout()">Yes, log out</button>
                        <button type="button" class="modal-btn secondary" onclick="closeLogoutModal()">Cancel</button>
                    </div>
                </div>
            </div>
            <form id="logout-form" class="hidden" action="{{ route('logout') }}" method="POST">
                @csrf
            </form>
            @include('components.header-script')
            <script src="{{ asset('js/watchlist.js') }}"></script>

            @unless ($user->steam_id)
                <div id="steamLoginModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="steamLoginTitle">
                    <div class="modal-content">
                        <h2 id="steamLoginTitle">Connect Steam account</h2>
                        <p>You need to connect your Steam account before you can list items for sale.</p>
                        <div class="modal-buttons">
                            <a href="{{ route('steam.login') }}" class="modal-btn primary">Connect Steam account</a>
                            <button type="button" class="modal-btn secondary" onclick="closeSteamLoginModal()">Cancel</button>
                        </div>
                    </div>
                </div>
                <script>
                    const steamLoginModal = document.getElementById('steamLoginModal');

                    function showSteamLoginModal() {
                        steamLoginModal.classList.remove('hidden');
                    }

                    function closeSteamLoginModal() {
                        steamLoginModal.classList.add('hidden');
                    }

                    steamLoginModal.addEventListener('click', (e) => {
                        if (e.target === steamLoginModal) closeSteamLoginModal();
                    });
                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') closeSteamLoginModal();
                    });
                </script>
            @endunless
        @endauth

        <main class="main">
            {{ $slot }}
        </main>
        <x-footer />
    </div>
</div>
</body>
</html>
