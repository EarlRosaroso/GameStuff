<x-layout title="Watchlist - GameStuff">
    <div class="listing-header">
        <h1>Watchlist</h1>
    </div>

    <div class="items-grid">
        @forelse ($watched as $watch)
            <x-item-card :item="$watch->marketItem ?? $watch->auctionItem" />
        @empty
            <div class="empty-state">
                <h2>No watched items on sale</h2>
                <p>Add items to your watchlist to follow them here. Items that are sold or ended are hidden.</p>
                <a class="btn primary" href="{{ route('user.dashboard') }}">Browse the market</a>
            </div>
        @endforelse
    </div>

    <x-page-links :pages="$watched" />
</x-layout>
