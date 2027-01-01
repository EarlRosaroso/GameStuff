<x-layout title="CS2 and Dota 2 marketplace - GameStuff" search="filterForm" :query="$filters->search">
    <x-slot:head>
        @php $description = 'Buy, sell and bid on Counter-Strike 2 and Dota 2 items with GSCoins. 1 GSCoin is 1 peso, and you can top up and cash out with GCash.'; @endphp
        <meta name="description" content="{{ $description }}">
        <meta property="og:title" content="CS2 and Dota 2 marketplace - GameStuff">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ route('home') }}">
        <meta property="og:image" content="{{ asset('preview.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="GameStuff: buy, sell and bid on CS2 and Dota 2 items">
        <meta name="twitter:card" content="summary_large_image">
    </x-slot:head>

    @if (session('error'))
        <p class="notice error" role="alert">{{ session('error') }}</p>
    @endif

    <div class="ending-soon">
        <section class="feature welcome">
            <h1>Buy and sell CS2 and Dota 2 items</h1>
            <p>Buy at a fixed price or bid in an auction. You pay with GSCoins.</p>
            @if ($pictured)
                <x-steam-image :item="$pictured" />
            @endif
            <div class="button-row">
                <a href="{{ route('register') }}" class="btn primary">Create account</a>
                <a href="#items" class="btn">Browse items</a>
            </div>
            <div class="stats-bar">
                <span><strong>{{ number_format($total) }}</strong> items available</span>
                <span><strong>2</strong> supported games</span>
                <span><strong>1 peso</strong> per GSCoin</span>
            </div>
        </section>
        @foreach ($endingSoon as $item)
            <x-item-card :item="$item" ending-soon />
        @endforeach
    </div>

    <div id="items">
        <x-market-list name="Listed items" :$pages :$total :$filters>
            <nav class="nav-row" aria-label="Item types and games">
                @foreach ([
                    ['All items', '', ''],
                    ['Market', 'market', ''],
                    ['Auctions', 'auction', ''],
                    ['CS2 items', '', '730'],
                    ['Dota 2 items', '', '570'],
                ] as [$label, $type, $game])
                    <a class="nav-btn" href="{{ $filters->url(['type' => $type ?: null, 'game' => $game ?: null]) }}"
                        @if ([$type, $game] === [$filters->type, $filters->game]) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </x-market-list>
    </div>

    <section class="guest-features">
        <h2>How GameStuff works</h2>
        <div class="features-grid">
            <div class="panel">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 9h16l-1 11H5L4 9Zm4 0V7a4 4 0 0 1 8 0v2"/></svg>
                <h3>Buy and sell items</h3>
                <p class="muted">Sell at a fixed price or start an auction. Items move through our Steam bots.</p>
            </div>
            <div class="panel">
                <x-coin />
                <h3>GSCoins</h3>
                <p class="muted">1 GSCoin is 1 peso. Top up with GCash and cash out to GCash.</p>
            </div>
            <div class="panel">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Zm-3.5 9 2.5 2.5 4.5-5"/></svg>
                <h3>Coins on hold</h3>
                <p class="muted">The seller gets the coins when the buyer accepts the Steam trade offer. If a fixed-price purchase fails, the coins go back to the buyer.</p>
            </div>
            <div class="panel">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm-6.5 9c0-4 2.5-6 6.5-6s6.5 2 6.5 6M16 4.5a3.5 3.5 0 0 1 0 6m2 4c2.3.8 3.5 2.7 3.5 5.5"/></svg>
                <h3>Messages and ratings</h3>
                <p class="muted">Message other users, and rate sellers after you buy from them.</p>
            </div>
        </div>
    </section>

    <x-guest-login-modal />
</x-layout>
