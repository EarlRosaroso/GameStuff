<x-layout title="GameStuff - Gaming Marketplace" search>
    @if (session('error'))
        <p class="notice error" role="alert">{{ session('error') }}</p>
    @endif

    @php
        $endingSoon = $AuctionItems->filter(fn ($item) => $item->end_time?->isFuture())->sortBy('end_time')->take(2);
        $pictured = $ListedItems->sortByDesc('price')->firstWhere('icon_url');
    @endphp
    <div class="ending-soon">
        <section class="feature welcome">
            <h1>Discover gaming treasures</h1>
            <p>Trade, collect, and upgrade your gaming inventory</p>
            @if ($pictured)
                <x-steam-image :item="$pictured" />
            @endif
            <div class="button-row">
                <a href="{{ route('register') }}" class="btn primary">Create account</a>
                <a href="#items" class="btn">Browse items</a>
            </div>
            <div class="stats-bar">
                <span><strong>{{ number_format($ListedItems->count() + $AuctionItems->count()) }}</strong> items available</span>
                <span><strong>2</strong> supported games</span>
                <span><strong>Secure</strong> trading</span>
            </div>
        </section>
        @foreach ($endingSoon as $item)
            <x-item-card :item="$item" ending-soon />
        @endforeach
    </div>

    <div class="listing-header" id="items">
        <h2 class="section-title">Featured Items</h2>
        <button type="button" class="filter-modal-btn" id="filterModalBtn">Filter and sort</button>
    </div>

    <div class="nav-row">
        <button type="button" class="nav-btn active" data-filter="all" aria-pressed="true">All items</button>
        <button type="button" class="nav-btn" data-filter="market" aria-pressed="false">Market</button>
        <button type="button" class="nav-btn" data-filter="auction" aria-pressed="false">Auctions</button>
        <button type="button" class="nav-btn" data-game="730" aria-pressed="false">CS2 items</button>
        <button type="button" class="nav-btn" data-game="570" aria-pressed="false">Dota 2 items</button>
    </div>

    <div class="items-grid" id="itemsContainer">
        @forelse ($ListedItems->concat($AuctionItems) as $item)
            <x-item-card :item="$item" />
        @empty
            <div class="empty-state">
                <h3>No Items Available</h3>
                <p>There are no items available at the moment. Check back later!</p>
            </div>
        @endforelse
    </div>

    <section class="guest-features">
        <h2>Why join GameStuff?</h2>
        <div class="features-grid">
            <div class="panel">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 9h16l-1 11H5L4 9Zm4 0V7a4 4 0 0 1 8 0v2"/></svg>
                <h3>Buy and sell items</h3>
                <p class="muted">Trade in-game items securely with other players</p>
            </div>
            <div class="panel">
                <x-coin />
                <h3>GSCoins system</h3>
                <p class="muted">Use our secure currency for all transactions</p>
            </div>
            <div class="panel">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Zm-3.5 9 2.5 2.5 4.5-5"/></svg>
                <h3>Secure trading</h3>
                <p class="muted">Protected transactions with trade lock system</p>
            </div>
            <div class="panel">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm-6.5 9c0-4 2.5-6 6.5-6s6.5 2 6.5 6M16 4.5a3.5 3.5 0 0 1 0 6m2 4c2.3.8 3.5 2.7 3.5 5.5"/></svg>
                <h3>Community</h3>
                <p class="muted">Join thousands of gamers in our marketplace</p>
            </div>
        </div>
    </section>

    <div id="filterModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="filterTitle">
        <div class="modal-content">
            <button type="button" class="close-btn" aria-label="Close" onclick="closeFilterModal()">&times;</button>
            <h2 class="modal-title" id="filterTitle">Filter and sort items</h2>
            <div>
                <label class="filter-label" for="game">Game</label>
                <select class="filter-select" id="game">
                    <option value="all">All Games</option>
                    <option value="570">Dota 2</option>
                    <option value="730">Counter-Strike 2</option>
                </select>
            </div>
            <div>
                <label class="filter-label" for="itemType">Item type</label>
                <select class="filter-select" id="itemType">
                    <option value="all">All Items</option>
                    <option value="market">Market Items</option>
                    <option value="auction">Auction Items</option>
                </select>
            </div>
            <div>
                <label class="filter-label" for="priceRange">Price range (e.g. 1-100)</label>
                <input type="text" class="filter-input" id="priceRange" placeholder="Min - Max">
            </div>
            <div>
                <label class="filter-label" for="sortBy">Sort by</label>
                <select class="filter-select" id="sortBy">
                    <option value="newest">Newest First</option>
                    <option value="price-low">Price: Low to High</option>
                    <option value="price-high">Price: High to Low</option>
                    <option value="name">Name: A to Z</option>
                </select>
            </div>
            <div class="modal-buttons">
                <button type="button" class="apply-filters-btn" id="applyFilters" onclick="applyFilters()">Apply Filters</button>
                <button type="button" class="apply-filters-btn secondary" id="resetFilters" onclick="resetFilters()">Reset Filters</button>
            </div>
        </div>
    </div>

    <div id="guestLoginModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="guestLoginTitle">
        <div class="modal-content">
            <h2 id="guestLoginTitle">Sign in required</h2>
            <p>You need to be logged in to view auctions, bid on auctions, and interact with other members of the community.</p>
            <div class="modal-buttons">
                <a href="{{ route('login') }}" class="modal-btn primary">Sign in</a>
                <a href="{{ route('register') }}" class="modal-btn secondary">Create account</a>
                <button type="button" class="modal-btn secondary" onclick="closeGuestLoginModal()">Cancel</button>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/escape-html.js') }}"></script>
    <script>
        // Filter modal functions
        function openFilterModal() {
            const modal = document.getElementById('filterModal');
            modal.classList.remove('hidden');
        }

        function closeFilterModal() {
            const modal = document.getElementById('filterModal');
            modal.classList.add('hidden');
        }

        // Guest login modal functions
        function showGuestLoginModal() {
            const modal = document.getElementById('guestLoginModal');
            modal.classList.remove('hidden');
        }

        function closeGuestLoginModal() {
            const modal = document.getElementById('guestLoginModal');
            modal.classList.add('hidden');
        }

        // Filter functions
        function applyFilters() {
            const gameFilter = document.getElementById('game').value;
            const itemTypeFilter = document.getElementById('itemType').value;
            const priceRange = document.getElementById('priceRange').value;
            const sortBy = document.getElementById('sortBy').value;
            
            console.log('Applying filters:', { gameFilter, itemTypeFilter, priceRange, sortBy });
            
            let items = Array.from(document.querySelectorAll('.item-card'));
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
                
                // Item type filter
                if (itemTypeFilter !== 'all') {
                    const itemType = item.getAttribute('data-type');
                    if (itemType !== itemTypeFilter) {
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
                    item.style.display = '';
                    visibleItems++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Sort items
            sortItems(sortBy);
            
            // Update UI
            updateFilterResults(visibleItems);
            
            // Close modal
            closeFilterModal();
        }
        
        function sortItems(sortBy) {
            const container = document.getElementById('itemsContainer');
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
        
        function updateFilterResults(visibleCount) {
            const totalItems = document.querySelectorAll('.item-card').length;
            const sectionTitle = document.querySelector('.section-title');
            const activeButton = document.querySelector('.nav-btn.active');
            
            let filterText = 'Featured Items';
            
            if (activeButton) {
                const filterType = activeButton.getAttribute('data-filter');
                const gameFilter = activeButton.getAttribute('data-game');
                
                if (filterType === 'market') filterText = 'Market Items';
                else if (filterType === 'auction') filterText = 'Auction Items';
                else if (gameFilter === '730') filterText = 'CS2 Items';
                else if (gameFilter === '570') filterText = 'Dota 2 Items';
            }
            
            if (visibleCount === 0) {
                sectionTitle.textContent = `No ${filterText} Available`;
            } else if (visibleCount === totalItems) {
                sectionTitle.textContent = filterText;
            } else {
                sectionTitle.textContent = `${filterText} (${visibleCount} of ${totalItems})`;
            }
        }
        
        function resetFilters() {
            document.getElementById('game').value = 'all';
            document.getElementById('itemType').value = 'all';
            document.getElementById('priceRange').value = '';
            document.getElementById('sortBy').value = 'newest';
            
            applyFilters();
        }

        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded - initializing guest dashboard');
            
            // Filter modal functionality
            const filterModalBtn = document.getElementById('filterModalBtn');
            if (filterModalBtn) {
                filterModalBtn.addEventListener('click', openFilterModal);
            }

            // Navigation buttons functionality
            const navButtons = document.querySelectorAll('.nav-btn');
            navButtons.forEach(button => {
                button.addEventListener('click', function() {
                    navButtons.forEach(btn => {
                        btn.classList.toggle('active', btn === this);
                        btn.setAttribute('aria-pressed', btn === this);
                    });
                    
                    // Get filter type
                    const filterType = this.getAttribute('data-filter');
                    const gameFilter = this.getAttribute('data-game');
                    
                    let items = Array.from(document.querySelectorAll('.item-card'));
                    let visibleItems = 0;
                    
                    // Apply filters based on button clicked
                    items.forEach(item => {
                        let shouldShow = true;
                        const itemAppId = item.getAttribute('data-appid');
                        const itemType = item.getAttribute('data-type');
                        
                        // All Items: Show everything
                        if (filterType === 'all') {
                            shouldShow = true;
                        }
                        // Market: Only market items (both CS2 and Dota 2)
                        else if (filterType === 'market') {
                            if (itemType !== 'market') {
                                shouldShow = false;
                            }
                        }
                        // Auctions: Only auction items (both CS2 and Dota 2)
                        else if (filterType === 'auction') {
                            if (itemType !== 'auction') {
                                shouldShow = false;
                            }
                        }
                        // CS2 Items: Only CS2 items (both market & auction)
                        else if (gameFilter === '730') {
                            if (itemAppId !== '730') {
                                shouldShow = false;
                            }
                        }
                        // Dota 2 Items: Only Dota 2 items (both market & auction)
                        else if (gameFilter === '570') {
                            if (itemAppId !== '570') {
                                shouldShow = false;
                            }
                        }
                        
                        // Show/hide item
                        if (shouldShow) {
                            item.style.display = '';
                            visibleItems++;
                        } else {
                            item.style.display = 'none';
                        }
                    });
                    
                    // Update UI
                    updateFilterResults(visibleItems);
                });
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

            // Helper functions
            function performSearch(query) {
                console.log(`Searching for: ${query}`);
                
                searchResults.innerHTML = `
                    <div class="result-item">Searching for "${escapeHtml(query)}"...</div>
                `;
                searchResults.style.display = 'block';
                
                filterItemsBySearch(query);
            }

            function filterItemsBySearch(query) {
                const items = document.querySelectorAll('.item-card');
                let hasMatches = false;
                
                items.forEach(item => {
                    const itemName = item.querySelector('.item-name').textContent.toLowerCase();
                    if (itemName.includes(query.toLowerCase())) {
                        item.style.display = '';
                        hasMatches = true;
                    } else {
                        item.style.display = 'none';
                    }
                });
                
                if (!hasMatches) {
                    searchResults.innerHTML = '<div class="result-item">No items found matching your search</div>';
                }
            }

            function showAllItems() {
                const items = document.querySelectorAll('.item-card');
                items.forEach(item => {
                    item.style.display = '';
                });
            }
        });

        // Close modals when clicking outside
        document.addEventListener('click', function(e) {
            if(e.target.id === 'guestLoginModal') {
                closeGuestLoginModal();
            }
            if(e.target.id === 'filterModal') {
                closeFilterModal();
            }
        });

        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeGuestLoginModal();
                closeFilterModal();
            }
        });
    </script>
</x-layout>
