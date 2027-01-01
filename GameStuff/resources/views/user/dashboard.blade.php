<x-layout title="Market - GameStuff" search>
    <h1 class="visually-hidden">Market</h1>
    <x-notices />

    @if ($endingSoon->isNotEmpty())
        <section class="ending-soon" aria-label="Auctions ending soon">
            @foreach ($endingSoon as $item)
                <x-item-card :item="$item" ending-soon :large="$loop->first" />
            @endforeach
        </section>
    @endif

    <div class="game-banners" role="group" aria-label="Filter market items by game">
        @foreach ([730 => 'Counter-Strike 2', 570 => 'Dota 2'] as $appid => $game)
            @php
                $count = $marketCounts[$appid] ?? 0;
                $chosen = $marketFilters->game === (string) $appid;
            @endphp
            {{-- A second click shows all games again --}}
            <a class="game-banner" data-game="{{ $appid }}" href="{{ $marketFilters->url(['game' => $chosen ? null : $appid]) }}" @if ($chosen) aria-current="true" @endif>
                <strong>{{ $game }}</strong>
                <span>{{ number_format($count) }} {{ Str::plural('item', $count) }}</span>
                @if ($pictured[$appid])
                    <x-steam-image :item="$pictured[$appid]" />
                @endif
            </a>
        @endforeach
    </div>

    <div class="nav-row">
        <a class="nav-btn" id="listed-button" href="#listed" aria-current="page">Market items</a>
        <a class="nav-btn" id="auctions-button" href="#auction">Auction items</a>
        <a class="nav-btn" id="recommended-button" href="#recommended">Popular hero items</a>
    </div>

    <div id="recommended" class="listing-section">
        <div class="listing-header">
            <h2 class="section-title">Popular hero items</h2>
        </div>

        @if ($updatedAt)
            <p class="recommendation-summary">Updated {{ $updatedAt->format('j F Y') }}</p>
        @endif

        @if (!empty($summary))
            <p class="recommendation-summary">{{ $summary }}</p>
        @endif

        <div class="items-grid">
            @forelse ($RecommendedItems as $item)
                <x-item-card :item="$item" />
            @empty
                <div class="empty-state">
                    <h3>No popular hero items</h3>
                    <p>No items for popular heroes are listed right now.</p>
                </div>
            @endforelse
        </div>
    </div>

    <div id="listed" @class(['listing-section active', 'filtered' => Str::contains(request()->getQueryString() ?? '', 'market_')])>
        <x-market-list name="Market items" :pages="$ListedItems" :total="$marketCounts->sum()" :filters="$marketFilters" />
    </div>

    <div id="auction" class="listing-section">
        <x-market-list name="Auction items" :pages="$AuctionItems" :total="$auctionCount" :filters="$auctionFilters" />
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Search functionality
            const searchBox = document.getElementById('searchBox');
            const searchResults = document.getElementById('searchResults');
            let searchTimeout = null;

            // The box keeps the name that the open list is filtered by
            searchBox.value = new URL(location.href).searchParams.get(location.hash === '#auction' ? 'auction_search' : 'market_search') ?? '';

            searchBox.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                const query = this.value.trim();

                if (query.length < 2) {
                    searchResults.style.display = 'none';
                    return;
                }

                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 400);
            });

            // Without a picked item: the name as typed, in the section that is open
            searchBox.addEventListener('keydown', function(event) {
                if (event.key !== 'Enter' || event.isComposing) return;

                clearTimeout(searchTimeout);
                openSearch(this.value.trim(), document.querySelector('.listing-section.active').id, ['page']);
            });

            // Close search results when clicking outside
            document.addEventListener('click', function(event) {
                if (!searchBox.contains(event.target) && !searchResults.contains(event.target)) {
                    searchResults.style.display = 'none';
                }
            });

            // Handle search result clicks
            searchResults.addEventListener('click', function(event) {
                const row = event.target.closest('.result-item[data-name]');
                if (!row) return;

                clearTimeout(searchTimeout);
                searchBox.value = row.dataset.name;
                searchResults.style.display = 'none';
                // The other filters could hide the picked item
                openSearch(row.dataset.name, row.dataset.type, ['page', 'game', 'price']);
            });

            document.querySelectorAll(tabs).forEach(tab => tab.addEventListener('click', e => {
                if (e.ctrlKey || e.metaKey || e.shiftKey) return; // a new tab or window
                e.preventDefault();
                openSection(tab.hash);
            }));
        });

        // The links to the sections; the page links of a list look the same
        const tabs = '.nav-btn[href^="#"]';

        // Helper functions
        // Loads the list filtered by name, without the named filters
        function openSearch(name, section, dropped) {
            const [hash, prefix] = section === 'auction' ? ['#auction', 'auction_'] : ['#listed', 'market_'];
            const url = new URL(location.href);

            dropped.forEach(filter => url.searchParams.delete(prefix + filter));
            url.searchParams.set(prefix + 'search', name);
            url.hash = hash;
            location.assign(url.href);
        }

        function performSearch(query) {
            const isStale = () => searchBox.value.trim() !== query;
            const showUnavailable = () => {
                if (isStale()) return;
                searchResults.innerHTML = '<div class="result-item">Suggestions are unavailable right now. Press Enter to search by name.</div>';
            };

            // Only opened here, so a late answer cannot reopen a closed dropdown
            searchResults.innerHTML = '<div class="result-item">Searching...</div>';
            searchResults.style.display = 'block';

            fetch('http://127.0.0.1:8001/search-ai?' + new URLSearchParams({ query })).then(answer => answer.json()).then(response => {
                if (!response.success) return showUnavailable();
                if (isStale()) return;

                searchResults.innerHTML = response.results.map(item => `
                    <button type="button" class="result-item" data-name="${escapeHtml(item.name)}" data-type="${escapeHtml(item.type)}">
                        ${escapeHtml(item.name)} <span class="muted">${item.type === 'auction' ? 'Auction' : 'Market'}</span>
                    </button>`).join('') || '<div class="result-item">No results found</div>';
            }).catch(showUnavailable);
        }

        // The section in the address, like #auction, so links from other pages open it too
        function showSection() {
            const type = ['auction', 'recommended'].find(id => location.hash === '#' + id) ?? 'listed';

            document.querySelectorAll('.listing-section').forEach(section => section.classList.toggle('active', section.id === type));
            document.querySelectorAll(`${tabs}, .side-nav a[href*="#"]`).forEach(link => {
                if (link.hash === '#' + type) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        // For links inside the page: opens a section without scrolling to it
        function openSection(hash) {
            if (location.hash !== hash) history.pushState(null, '', hash);
            showSection();
        }

        // The browser cannot scroll to a section that is still hidden
        function showAddressedSection() {
            showSection();
            document.querySelector('.listing-section.active').scrollIntoView();
        }

        window.addEventListener('hashchange', showAddressedSection);
        showAddressedSection();
    </script>
</x-layout>
