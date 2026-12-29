<x-layout title="GameStuff - Market" search>
    <h1>Market</h1>

    <div class="nav-row">
        <a class="nav-btn" id="listed-button" href="#listed" aria-current="page">Market items</a>
        <a class="nav-btn" id="auctions-button" href="#auction">Auction items</a>
        <a class="nav-btn" id="recommended-button" href="#recommended">Recommended items</a>
    </div>

    <div id="recommended" class="listing-section">
        <div class="listing-header">
            <h2 class="section-title">AI Recommended Items</h2>
        </div>

        @if (!empty($summary))
            <p class="recommendation-summary">{{ $summary }}</p>
        @endif

        <div class="items-grid" id="recommendedItemsContainer">
            @forelse ($RecommendedItems as $item)
                <x-item-card :item="$item" />
            @empty
                <div class="empty-state">
                    <h3>No Recommendations Yet</h3>
                    <p>Your AI recommendations will appear here once ready.</p>
                </div>
            @endforelse
        </div>
    </div>

    <div id="listed" class="listing-section active">
        @php
            $endingSoon = $AuctionItems->filter(fn ($item) => $item->end_time?->isFuture())->sortBy('end_time')->take(3);
        @endphp
        @if ($endingSoon->isNotEmpty())
            <section class="ending-soon" aria-label="Auctions ending soon">
                @foreach ($endingSoon as $item)
                    <x-item-card :item="$item" ending-soon />
                @endforeach
            </section>
        @endif

        <div class="listing-header">
            <h2 class="section-title">Market Items</h2>
            <button type="button" class="filter-modal-btn" id="marketFilterModalBtn">Filter options</button>
        </div>

        <div class="items-grid" id="marketItemsContainer">
            @forelse ($ListedItems as $item)
                <x-item-card :item="$item" />
            @empty
                <div class="empty-state">
                    <h3>No Market Items Found</h3>
                    <p>There are no market items available at the moment.</p>
                </div>
            @endforelse
        </div>
    </div>

    <div id="auction" class="listing-section">
        <div class="listing-header">
            <h2 class="section-title">Auction Items</h2>
            <button type="button" class="filter-modal-btn" id="auctionFilterModalBtn">Filter options</button>
        </div>

        <div class="items-grid" id="auctionItemsContainer">
            @forelse ($AuctionItems as $item)
                <x-item-card :item="$item" />
            @empty
                <div class="empty-state">
                    <h3>No Auction Items Found</h3>
                    <p>There are no auction items available at the moment.</p>
                </div>
            @endforelse
        </div>
    </div>

    @foreach (['market' => 'Market', 'auction' => 'Auction'] as $key => $name)
        <div id="{{ $key }}FilterModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="{{ $key }}FilterTitle">
            <div class="modal-content">
                <button type="button" class="close-btn" aria-label="Close" onclick="close{{ $name }}FilterModal()">&times;</button>
                <h2 class="modal-title" id="{{ $key }}FilterTitle">Filter {{ $name }} Items</h2>
                <div>
                    <label class="filter-label" for="{{ $key }}Game">Game</label>
                    <select class="filter-select" id="{{ $key }}Game">
                        <option value="all">All Games</option>
                        <option value="570">Dota 2</option>
                        <option value="730">Counter-Strike 2</option>
                    </select>
                </div>
                <div>
                    <label class="filter-label" for="{{ $key }}PriceRange">Price range (e.g. 1-100)</label>
                    <input type="text" class="filter-input" id="{{ $key }}PriceRange" placeholder="Min - Max">
                </div>
                <div>
                    <label class="filter-label" for="{{ $key }}SortBy">Sort by</label>
                    <select class="filter-select" id="{{ $key }}SortBy">
                        <option value="newest">Newest First</option>
                        <option value="price-low">Price: Low to High</option>
                        <option value="price-high">Price: High to Low</option>
                        <option value="name">Name: A to Z</option>
                    </select>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="apply-filters-btn" id="{{ $key }}ApplyFilters" onclick="apply{{ $name }}Filters()">Apply Filters</button>
                    <button type="button" class="apply-filters-btn secondary" id="{{ $key }}ResetFilters" onclick="reset{{ $name }}Filters()">Reset Filters</button>
                </div>
            </div>
        </div>
    @endforeach

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Dashboard-specific JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize filter modals
            const marketFilterBtn = document.getElementById('marketFilterModalBtn');
            const auctionFilterBtn = document.getElementById('auctionFilterModalBtn');
            
            if (marketFilterBtn) {
                marketFilterBtn.addEventListener('click', openMarketFilterModal);
            }
            
            if (auctionFilterBtn) {
                auctionFilterBtn.addEventListener('click', openAuctionFilterModal);
            }

            // Close modals when clicking outside
            document.addEventListener('click', (e) => {
                if(e.target.id === 'marketFilterModal') {
                    closeMarketFilterModal();
                }
                if(e.target.id === 'auctionFilterModal') {
                    closeAuctionFilterModal();
                }
            });

            // Close modals with Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeMarketFilterModal();
                    closeAuctionFilterModal();
                }
            });

            // Search functionality
            const searchBox = document.getElementById('searchBox');
            const searchResults = document.getElementById('searchResults');
            let searchTimeout = null;

            searchBox.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                const query = this.value.trim();

                if (query.length < 2) {
                    searchResults.style.display = 'none';
                    showAllItems();
                    return;
                }

                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 400);
            });

            // Close search results when clicking outside
            document.addEventListener('click', function(event) {
                if (!searchBox.contains(event.target) && !searchResults.contains(event.target)) {
                    searchResults.style.display = 'none';
                }
            });

            // Handle search result clicks
            searchResults.addEventListener('click', function(event) {
                if (event.target.classList.contains('result-item')) {
                    searchBox.value = event.target.textContent;
                    searchResults.style.display = 'none';
                    performSearch(event.target.textContent);
                }
            });

            // AI Search functionality
            let aiSearchTimeout = null;

            $('#searchBox').on('input', function() {
                let query = $(this).val().trim();

                if(query.length < 2) {
                    $('#results').empty();
                    $('.item-card').show();
                    clearTimeout(aiSearchTimeout);
                    return;
                }

                clearTimeout(aiSearchTimeout);

                aiSearchTimeout = setTimeout(() => {
                    $.get('http://127.0.0.1:8001/search-ai', { query: query }, function(response) {
                        console.log('🔍 AI search response:', response);

                        $('#results').empty();

                        if(response.success && response.results.length > 0){
                            response.results.forEach(item => {
                                let parts = item.search_text.split(' ');

                                const removeWords = [
                                    'Wearable', 'Back', 'Misc', 'Weapon', 'Off-Hand', 
                                    'Arms', 
                                    item.price?.toString()
                                ];
                                parts = parts.filter(word => !removeWords.includes(word));
                                parts = [...new Set(parts)];

                                let rarity = item.rarity ?? '';
                                let nameIndex = parts.findIndex(w => w === item.name.split(' ')[0]);
                                if (rarity && nameIndex >= 0) {
                                    parts.splice(parts.indexOf(rarity), 1);
                                    parts.splice(nameIndex + 1, 0, rarity);
                                }

                                $('#results').append('<div class="result-item">' + escapeHtml(parts.join(' ')) + '</div>');
                            });

                            const activeSection = $('.listing-section.active');
                            activeSection.find('.item-card').each(function() {
                                const boxName = $(this).find('.item-name').text().toLowerCase();
                                const match = response.results.some(item => 
                                    item.name.toLowerCase() === boxName || boxName.includes(item.name.toLowerCase())
                                );
                                $(this).toggle(match);
                            });

                        } else {
                            $('#results').append('<div class="result-item">No results found</div>');
                            $('.listing-section.active .item-card').hide();
                        }
                    })
                    .fail(function(err) {
                        console.error('❌ AI search request failed:', err);
                        $('#results').empty().append('<div class="result-item">Error fetching results</div>');
                        $('.item-card').show();
                    });
                }, 400);
            });
        });

        // Filter Modal functions
        function openMarketFilterModal() {
            const modal = document.getElementById('marketFilterModal');
            modal.classList.remove('hidden');
        }

        function closeMarketFilterModal() {
            const modal = document.getElementById('marketFilterModal');
            modal.classList.add('hidden');
        }

        function openAuctionFilterModal() {
            const modal = document.getElementById('auctionFilterModal');
            modal.classList.remove('hidden');
        }

        function closeAuctionFilterModal() {
            const modal = document.getElementById('auctionFilterModal');
            modal.classList.add('hidden');
        }

        // Filter functions for Market Items
        function applyMarketFilters() {
            const gameFilter = document.getElementById('marketGame').value;
            const priceRange = document.getElementById('marketPriceRange').value;
            const sortBy = document.getElementById('marketSortBy').value;
            
            console.log('Applying market filters:', { gameFilter, priceRange, sortBy });
            
            let items = Array.from(document.querySelectorAll('#marketItemsContainer .item-card'));
            let visibleItems = 0;
            
            // Apply filters
            items.forEach(item => {
                let shouldShow = true;
                
                // Game filter
                if (gameFilter !== 'all') {
                    const itemAppId = item.getAttribute('data-appid');
                    if (itemAppId !== gameFilter) {
                        shouldShow = false;
                    }
                }
                
                // Price range filter
                if (priceRange.trim() !== '') {
                    const priceRanges = priceRange.split('-').map(p => p.trim());
                    if (priceRanges.length === 2) {
                        const minPrice = parseInt(priceRanges[0]) || 0;
                        const maxPrice = parseInt(priceRanges[1]) || Infinity;
                        const itemPrice = parseInt(item.getAttribute('data-price'));
                        
                        if (itemPrice < minPrice || itemPrice > maxPrice) {
                            shouldShow = false;
                        }
                    }
                }
                
                // Show/hide item
                if (shouldShow) {
                    item.style.display = 'block';
                    visibleItems++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Sort items
            sortMarketItems(sortBy);
            
            // Update UI
            updateMarketFilterResults(visibleItems, items.length);
            
            // Close modal
            closeMarketFilterModal();
        }
        
        function sortMarketItems(sortBy) {
            const container = document.getElementById('marketItemsContainer');
            const items = Array.from(container.querySelectorAll('.item-card'));
            
            items.sort((a, b) => {
                switch(sortBy) {
                    case 'price-low':
                        return parseInt(a.getAttribute('data-price')) - parseInt(b.getAttribute('data-price'));
                    case 'price-high':
                        return parseInt(b.getAttribute('data-price')) - parseInt(a.getAttribute('data-price'));
                    case 'name':
                        return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
                    case 'newest':
                    default:
                        return parseInt(b.getAttribute('data-created')) - parseInt(a.getAttribute('data-created'));
                }
            });
            
            // Re-append items in sorted order
            items.forEach(item => container.appendChild(item));
        }
        
        function updateMarketFilterResults(visibleCount, totalCount) {
            const sectionTitle = document.querySelector('#listed .section-title');
            
            if (visibleCount === 0) {
                sectionTitle.textContent = 'No Market Items Match Your Filters';
            } else if (visibleCount === totalCount) {
                sectionTitle.textContent = 'Market Items';
            } else {
                sectionTitle.textContent = `Market Items (${visibleCount} of ${totalCount})`;
            }
        }
        
        function resetMarketFilters() {
            document.getElementById('marketGame').value = 'all';
            document.getElementById('marketPriceRange').value = '';
            document.getElementById('marketSortBy').value = 'newest';
            
            applyMarketFilters();
        }

        // Filter functions for Auction Items
        function applyAuctionFilters() {
            const gameFilter = document.getElementById('auctionGame').value;
            const priceRange = document.getElementById('auctionPriceRange').value;
            const sortBy = document.getElementById('auctionSortBy').value;
            
            console.log('Applying auction filters:', { gameFilter, priceRange, sortBy });
            
            let items = Array.from(document.querySelectorAll('#auctionItemsContainer .item-card'));
            let visibleItems = 0;
            
            // Apply filters
            items.forEach(item => {
                let shouldShow = true;
                
                // Game filter
                if (gameFilter !== 'all') {
                    const itemAppId = item.getAttribute('data-appid');
                    if (itemAppId !== gameFilter) {
                        shouldShow = false;
                    }
                }
                
                // Price range filter
                if (priceRange.trim() !== '') {
                    const priceRanges = priceRange.split('-').map(p => p.trim());
                    if (priceRanges.length === 2) {
                        const minPrice = parseInt(priceRanges[0]) || 0;
                        const maxPrice = parseInt(priceRanges[1]) || Infinity;
                        const itemPrice = parseInt(item.getAttribute('data-price'));
                        
                        if (itemPrice < minPrice || itemPrice > maxPrice) {
                            shouldShow = false;
                        }
                    }
                }
                
                // Show/hide item
                if (shouldShow) {
                    item.style.display = 'block';
                    visibleItems++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Sort items
            sortAuctionItems(sortBy);
            
            // Update UI
            updateAuctionFilterResults(visibleItems, items.length);
            
            // Close modal
            closeAuctionFilterModal();
        }
        
        function sortAuctionItems(sortBy) {
            const container = document.getElementById('auctionItemsContainer');
            const items = Array.from(container.querySelectorAll('.item-card'));
            
            items.sort((a, b) => {
                switch(sortBy) {
                    case 'price-low':
                        return parseInt(a.getAttribute('data-price')) - parseInt(b.getAttribute('data-price'));
                    case 'price-high':
                        return parseInt(b.getAttribute('data-price')) - parseInt(a.getAttribute('data-price'));
                    case 'name':
                        return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
                    case 'newest':
                    default:
                        return parseInt(b.getAttribute('data-created')) - parseInt(a.getAttribute('data-created'));
                }
            });
            
            // Re-append items in sorted order
            items.forEach(item => container.appendChild(item));
        }
        
        function updateAuctionFilterResults(visibleCount, totalCount) {
            const sectionTitle = document.querySelector('#auction .section-title');
            
            if (visibleCount === 0) {
                sectionTitle.textContent = 'No Auction Items Match Your Filters';
            } else if (visibleCount === totalCount) {
                sectionTitle.textContent = 'Auction Items';
            } else {
                sectionTitle.textContent = `Auction Items (${visibleCount} of ${totalCount})`;
            }
        }
        
        function resetAuctionFilters() {
            document.getElementById('auctionGame').value = 'all';
            document.getElementById('auctionPriceRange').value = '';
            document.getElementById('auctionSortBy').value = 'newest';
            
            applyAuctionFilters();
        }

        // Helper functions
        function performSearch(query) {
            console.log(`Searching for: ${query}`);
            
            // Show some mock results for demonstration
            searchResults.innerHTML = `
                <div class="result-item">Searching for "${escapeHtml(query)}"...</div>
                <div class="result-item">"${escapeHtml(query)}" in Counter-Strike 2</div>
                <div class="result-item">"${escapeHtml(query)}" in DOTA 2</div>
            `;
            searchResults.style.display = 'block';
            
            // Filter items based on search
            filterItemsBySearch(query);
        }

        function filterItemsBySearch(query) {
            const activeSection = document.querySelector('.listing-section.active');
            const items = activeSection.querySelectorAll('.item-card');
            let hasMatches = false;
            
            items.forEach(item => {
                const itemName = item.querySelector('.item-name').textContent.toLowerCase();
                if (itemName.includes(query.toLowerCase())) {
                    item.style.display = 'block';
                    hasMatches = true;
                } else {
                    item.style.display = 'none';
                }
            });
        }

        function showAllItems() {
            const activeSection = document.querySelector('.listing-section.active');
            const items = activeSection.querySelectorAll('.item-card');
            items.forEach(item => {
                item.style.display = 'block';
            });
        }

        // The section in the address, like #auction, so links from other pages open it too
        function showSection() {
            const type = ['auction', 'recommended'].find(id => location.hash === '#' + id) ?? 'listed';

            document.querySelectorAll('.listing-section').forEach(section => section.classList.toggle('active', section.id === type));
            document.querySelectorAll('.nav-btn, .side-nav a[href*="#"]').forEach(link => {
                if (link.hash === '#' + type) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        window.addEventListener('hashchange', showSection);
        showSection();
    </script>
</x-layout>
