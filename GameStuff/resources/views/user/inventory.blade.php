@php
    $user = auth()->user();
    $games = [730 => 'Counter-Strike 2', 570 => 'Dota 2'];
    $link = fn ($game, $page) => '?' . http_build_query(['game' => $game, 'page' => $page] + ($searchTerm ? ['search' => $searchTerm] : []));

    // The messages of the controller hold the app id and sometimes a raw exception, so only the game is shown
    $failedGames = collect($games)->filter(fn ($name, $appid) => Str::contains(implode(' ', $inventoryErrors), "App ID {$appid}"));

    $startPage = max(1, min($currentPage - 2, $totalPages - 4));
    $endPage = min($totalPages, $startPage + 4);

    // Sent with both listing forms, filled in when an item is opened
    $itemFields = ['steam_asset_id', 'classid', 'instanceid', 'name', 'icon_url', 'appid', 'contextid', 'raw_metadata', 'rarity', 'lore', 'tags'];
@endphp

<x-layout title="Steam Inventory - GameStuff">
    <h1>Steam inventory</h1>
    <p class="muted">Only tradable items are shown. Our bots are named GSMarket or GSAuction followed by a number.</p>

    <p id="inventoryLoading" class="notice hidden" role="status">Loading inventory...</p>
    <p id="inventoryFailed" class="notice error hidden" role="alert">
        The inventory could not be loaded. <a href="{{ route('steam.inventory') }}">Reload the page</a>
    </p>

    {{-- The script replaces this part with the same part of the next page --}}
    <div id="inventoryContent" tabindex="-1">
        @if ($errors->any())
            <p class="notice error" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($user->trade_disabled)
            <p class="notice error">
                <strong>You are trade banned.</strong>
                @if ($user->trade_ban_reason)
                    Reason: {{ $user->trade_ban_reason }}
                @endif
                @if ($user->trade_ban_ends_at)
                    Ends: {{ $user->trade_ban_ends_at->format('M d, Y H:i') }}
                @endif
            </p>
        @endif

        <div class="listing-header">
            <nav class="nav-row" aria-label="Game">
                @foreach (['all' => 'All games'] + $games as $game => $name)
                    <a href="{{ $link($game, 1) }}" class="nav-btn" @if ($selectedGame == $game) aria-current="page" @endif>{{ $name }}</a>
                @endforeach
            </nav>

            <form id="searchForm" class="inventory-search" method="GET" action="{{ request()->url() }}">
                <div class="search-container">
                    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M11 5a6 6 0 1 0 0 12 6 6 0 0 0 0-12Zm4.5 10.5L20 20"/></svg>
                    <input type="text" name="search" id="inventorySearch" class="search-box" aria-label="Search your items by name"
                        placeholder="Search items by name, then press Enter" value="{{ $searchTerm }}">
                </div>
                <button type="button" id="clearSearch" @class(['btn', 'hidden' => !$searchTerm])>Clear</button>
                <input type="hidden" name="game" value="{{ $selectedGame }}">
                <input type="hidden" name="page" value="1">
            </form>
        </div>

        @if ($failedGames->isNotEmpty())
            <p class="notice error" role="alert">
                We could not load your {{ $failedGames->join(' and ') }} items from Steam. Your Steam inventory may be private, or Steam may be down.
                <a href="{{ $link($selectedGame, 1) }}">Try again</a>
            </p>
        @endif

        @if (count($paginatedItems))
            <p class="muted inventory-count">{{ number_format($totalItems) }} {{ Str::plural('item', $totalItems) }}@if ($searchTerm) for "{{ $searchTerm }}"@endif</p>

            <div class="items-grid">
                @foreach ($paginatedItems as $item)
                    @php
                        $fields = [
                            'steam_asset_id' => $item['assetid'],
                            'classid' => $item['classid'],
                            'instanceid' => $item['instanceid'],
                            'name' => $item['name'],
                            'icon_url' => $item['icon_url'],
                            'appid' => $item['appid'],
                            'contextid' => 2,
                            'raw_metadata' => $item['raw_metadata'],
                            'rarity' => $item['rarity'],
                            'lore' => collect($item['raw_metadata']['descriptions'] ?? [])->pluck('value')->implode(' '),
                            'tags' => collect($item['raw_metadata']['tags'] ?? [])->pluck('localized_tag_name')->implode(', '),
                        ];
                        $tileItem = (object) ($item + ['full_icon_url' => null]);
                    @endphp
                    <article class="item-card" data-item="{{ json_encode($fields) }}">
                        <x-rarity-tile :item="$tileItem" class="item-tile">
                            <x-steam-image :item="$tileItem" />
                        </x-rarity-tile>
                        <h3 class="item-name">{{ $item['name'] }}</h3>
                        <p class="item-game">{{ $games[$item['appid']] }}</p>
                        <x-rarity-tile :item="$tileItem" tag="p" class="item-rarity">{{ $item['rarity'] }}</x-rarity-tile>
                        <div class="listing-actions">
                            <button type="button" class="btn list-btn" @if ($user->trade_disabled) disabled title="You are trade banned" @endif>List item</button>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($totalPages > 1)
                <nav class="nav-row" aria-label="Pages">
                    @if ($currentPage > 1)
                        <a href="{{ $link($selectedGame, $currentPage - 1) }}" class="nav-btn">Previous</a>
                    @endif
                    @for ($page = $startPage; $page <= $endPage; $page++)
                        <a href="{{ $link($selectedGame, $page) }}" class="nav-btn" aria-label="Page {{ $page }}" @if ($page == $currentPage) aria-current="page" @endif>{{ $page }}</a>
                    @endfor
                    @if ($currentPage < $totalPages)
                        <a href="{{ $link($selectedGame, $currentPage + 1) }}" class="nav-btn">Next</a>
                    @endif
                </nav>
                <p class="muted">Page {{ $currentPage }} of {{ $totalPages }}</p>
            @endif
        @elseif ($totalItems)
            {{-- Past the last page, for example after listing the only item on it --}}
            <div class="empty-state">
                <h2>No items on this page</h2>
                <p><a href="{{ $link($selectedGame, 1) }}">Go to the first page</a></p>
            </div>
        @elseif ($failedGames->isEmpty() || $searchTerm)
            <div class="empty-state">
                <h2>No items found</h2>
                <p>
                    @if ($searchTerm)
                        No items match "{{ $searchTerm }}". Try different keywords.
                    @else
                        You have no tradable {{ $games[$selectedGame] ?? 'Counter-Strike 2 or Dota 2' }} items.
                    @endif
                </p>
            </div>
        @endif
    </div>

    <x-modal id="itemModal" title="List this item">
        <button type="button" class="close-btn" aria-label="Close" onclick="this.closest('dialog').close()">&times;</button>
        <div id="modalImage"></div>
        <dl class="facts">
            <div>
                <dt>Game</dt>
                <dd id="modalGame"></dd>
            </div>
            <div>
                <dt>Rarity</dt>
                <dd id="modalRarity"></dd>
            </div>
            <div>
                <dt>Asset ID</dt>
                <dd id="modalAssetId"></dd>
            </div>
        </dl>

        <p id="listingErrors" class="form-errors" role="alert"></p>

        <div id="listingChoice" class="stack">
            <h3>How do you want to sell it?</h3>
            <div class="modal-buttons">
                <button type="button" class="modal-btn primary" data-show="marketplaceForm">Marketplace, fixed price</button>
                <button type="button" class="modal-btn primary" data-show="auctionForm">Auction, bidding</button>
            </div>
        </div>

        @foreach (['marketplaceForm' => 'steam.items.store', 'auctionForm' => 'auction.items.store'] as $id => $action)
            <form id="{{ $id }}" class="stack hidden" method="POST" action="{{ route($action) }}">
                @csrf
                @foreach ($itemFields as $field)
                    <input type="hidden" name="{{ $field }}">
                @endforeach
                <input type="hidden" name="steam_id" value="{{ $user->steam_id }}">

                @if ($id === 'marketplaceForm')
                    <h3>List in marketplace</h3>
                    <div>
                        <label class="filter-label" for="modalPrice"><x-coin /> Price in GSCoins</label>
                        <input type="number" class="filter-input" name="price" id="modalPrice" required min="1" step="1">
                    </div>
                @else
                    <h3>List as auction</h3>
                    <div>
                        <label class="filter-label" for="startingBid"><x-coin /> Starting bid in GSCoins</label>
                        <input type="number" class="filter-input" name="starting_bid" id="startingBid" required min="1" step="1">
                    </div>
                    <div>
                        <label class="filter-label" for="buyoutPrice"><x-coin /> Buyout price in GSCoins (optional)</label>
                        <input type="number" class="filter-input" name="buyout_price" id="buyoutPrice" min="1" step="1">
                    </div>
                    <div>
                        <label class="filter-label" for="endTime">Auction end time, at least 8 days from now</label>
                        <input type="datetime-local" class="filter-input" name="end_time" id="endTime" required aria-describedby="endTimeHint">
                        <p class="muted" id="endTimeHint">In {{ config('app.timezone') }} time.</p>
                    </div>
                @endif

                <div class="modal-buttons">
                    <button type="submit" class="modal-btn primary" autocomplete="off">{{ $id === 'marketplaceForm' ? 'Confirm listing' : 'Start auction' }}</button>
                    <button type="button" class="modal-btn secondary" data-show="listingChoice">Back</button>
                </div>
            </form>
        @endforeach
    </x-modal>

    <x-modal id="tradeConfirmModal" title="Confirm your trade">
        <p>Please check your Steam client and authenticator app to confirm the trade offer for <strong data-item-name></strong>.</p>
        <p>Do not leave this page until the trade is completed. You can close this message: the result will still appear here.</p>
        <div class="modal-buttons">
            <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Close</button>
        </div>
    </x-modal>

    <x-modal id="tradeAcceptedModal" title="Trade accepted">
        <p><strong data-item-name></strong> has been successfully listed and traded to our bot.</p>
        <div class="modal-buttons">
            <button type="button" class="modal-btn primary" onclick="this.closest('dialog').close()">OK</button>
        </div>
    </x-modal>

    <x-modal id="tradeRejectedModal" title="Trade declined">
        <p>You declined our trade offer for <strong data-item-name></strong>. You can retry listing in <span id="retryCountdown">30</span> seconds.</p>
        <div class="modal-buttons">
            <button type="button" id="retryListingButton" class="modal-btn primary" disabled>Retry listing</button>
            <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Close</button>
        </div>
    </x-modal>

    <x-modal id="tradeEndedModal" title="Trade closed">
        <p><strong data-item-name></strong> <span id="tradeEndedText"></span></p>
        <div class="modal-buttons">
            <button type="button" class="modal-btn primary" onclick="this.closest('dialog').close()">OK</button>
        </div>
    </x-modal>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const content = document.getElementById('inventoryContent');
            const itemModal = document.getElementById('itemModal');
            const confirmModal = document.getElementById('tradeConfirmModal');
            const acceptedModal = document.getElementById('tradeAcceptedModal');
            const rejectedModal = document.getElementById('tradeRejectedModal');
            const endedModal = document.getElementById('tradeEndedModal');
            const listingErrors = document.getElementById('listingErrors');
            const marketForm = document.getElementById('marketplaceForm');
            const auctionForm = document.getElementById('auctionForm');
            const retryButton = document.getElementById('retryListingButton');

            // ------------------- Pages, game tabs and search ------------------- //
            let lastLoad = 0;

            async function loadPage(url, addToHistory = true) {
                const load = ++lastLoad;
                const loading = document.getElementById('inventoryLoading');
                const failed = document.getElementById('inventoryFailed');
                loading.classList.remove('hidden');
                failed.classList.add('hidden');
                if (addToHistory) history.pushState({}, '', url);

                try {
                    const response = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html, application/xhtml+xml'
                        }
                    });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const { html } = await response.json();
                    if (load !== lastLoad) return; // a newer page is on its way

                    const page = new DOMParser().parseFromString(html, 'text/html');
                    content.replaceChildren(...page.getElementById('inventoryContent').childNodes);
                    // Scripts from the parser do not run, and the pictures need theirs when the first page had none
                    content.querySelectorAll('script').forEach(script => {
                        const copy = document.createElement('script');
                        copy.textContent = script.textContent;
                        script.replaceWith(copy);
                    });
                    content.focus({ preventScroll: true });
                    content.scrollIntoView({ block: 'start' });
                } catch (error) {
                    console.error('Error loading page:', error);
                    if (load !== lastLoad) return;
                    failed.querySelector('a').href = url;
                    failed.classList.remove('hidden');
                } finally {
                    if (load === lastLoad) loading.classList.add('hidden');
                }
            }

            window.addEventListener('popstate', () => loadPage(location.href, false));

            function clearSearch() {
                document.getElementById('inventorySearch').value = '';
                document.getElementById('clearSearch').classList.add('hidden');

                const url = new URL(location.href);
                if (!url.searchParams.get('search')) return;
                url.searchParams.delete('search');
                url.searchParams.set('page', '1');
                loadPage(url.href);
            }

            // On the container, which stays when its content is replaced
            content.addEventListener('click', e => {
                const link = e.target.closest('a[href^="?"]');
                const card = e.target.closest('.item-card');

                if (link) {
                    if (e.ctrlKey || e.metaKey || e.shiftKey) return; // a new tab or window
                    e.preventDefault();
                    loadPage(link.href);
                } else if (e.target.id === 'clearSearch') {
                    clearSearch();
                } else if (card && !card.querySelector('.list-btn').disabled) {
                    openItem({
                        fields: JSON.parse(card.dataset.item),
                        game: card.querySelector('.item-game').textContent,
                        tile: card.querySelector('.item-tile').cloneNode(true)
                    });
                }
            });

            content.addEventListener('submit', e => {
                e.preventDefault();
                loadPage(`${e.target.action}?${new URLSearchParams(new FormData(e.target))}`);
            });

            content.addEventListener('input', e => {
                document.getElementById('clearSearch').classList.toggle('hidden', !e.target.value.trim());
            });

            content.addEventListener('keydown', e => {
                if (e.key === 'Escape' && e.target.id === 'inventorySearch') clearSearch();
            });

            // ------------------- Item dialog ------------------- //
            let currentItem = null; // the item in the dialog
            let sending = false;
            let cooldown = 0; // seconds until the next auction can be listed

            function showPart(id) {
                ['listingChoice', 'marketplaceForm', 'auctionForm'].forEach(part => {
                    document.getElementById(part).classList.toggle('hidden', part !== id);
                });
                listingErrors.textContent = '';
            }

            itemModal.querySelectorAll('[data-show]').forEach(button => {
                button.addEventListener('click', () => showPart(button.dataset.show));
            });

            function openItem(item) {
                currentItem = item;
                document.getElementById('itemModalTitle').textContent = item.fields.name;
                document.getElementById('modalImage').replaceChildren(item.tile);
                document.getElementById('modalGame').textContent = item.game;
                document.getElementById('modalRarity').textContent = item.fields.rarity;
                document.getElementById('modalAssetId').textContent = item.fields.steam_asset_id;

                [marketForm, auctionForm].forEach(form => {
                    form.reset();
                    Object.entries(item.fields).forEach(([name, value]) => {
                        form.elements[name].value = typeof value === 'object' ? JSON.stringify(value) : value;
                    });
                });

                showPart('listingChoice');
                if (!itemModal.open) itemModal.showModal();
            }

            function showErrors(messages) {
                listingErrors.textContent = messages.join('\n');
                listingErrors.scrollIntoView({ block: 'nearest' }); // on a phone the submit button is further down
            }

            function updateButtons() {
                const auctionButton = auctionForm.querySelector('[type="submit"]');
                marketForm.querySelector('[type="submit"]').disabled = sending;
                auctionButton.disabled = sending || cooldown > 0;
                auctionButton.textContent = cooldown > 0 ? `Please wait (${cooldown}s)...` : 'Start auction';
            }

            function startCooldown() {
                cooldown = 10;
                const timer = setInterval(() => {
                    cooldown--;
                    if (cooldown === 0) clearInterval(timer);
                    updateButtons();
                }, 1000);
            }

            function checkMarket() {
                return document.getElementById('modalPrice').value >= 1 ? [] : ['Please enter a valid price (at least 1 coin)'];
            }

            function checkAuction() {
                const messages = [];
                const startingBid = parseFloat(document.getElementById('startingBid').value) || 0;
                const buyoutPrice = parseFloat(document.getElementById('buyoutPrice').value);
                // Both on the server's clock, because the server reads the value in its own timezone
                const endTime = new Date(`${document.getElementById('endTime').value}Z`);
                const serverNow = Date.now() + {{ now()->offset * 1000 }};

                if (startingBid <= 0) messages.push('Starting Bid must be at least 1.');
                if (buyoutPrice <= startingBid) messages.push('Buyout Price must be greater than Starting Bid.');
                if (endTime - serverNow < 8 * 24 * 60 * 60 * 1000) messages.push('Auction End Time must be at least 8 days from now.');

                return messages;
            }

            async function listItem(form, statusUrl) {
                const item = currentItem;
                // The seller may have opened another item in the meantime
                const refuse = messages => {
                    if (!itemModal.open) itemModal.showModal();
                    showErrors(item === currentItem ? messages : [`${item.fields.name}:`, ...messages]);
                };
                listingErrors.textContent = '';
                sending = true;
                updateButtons();

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': form.elements._token.value,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new FormData(form)
                    });
                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        refuse(data.errors ? Object.values(data.errors).flat() : [data.message || 'An unexpected error occurred.']);
                    } else if (data.trade?.success === false) {
                        refuse(['No trade offer was sent, so this item is not listed. Please try again later.']);
                    } else {
                        if (item === currentItem) itemModal.close();
                        confirming = item;
                        showDialog(confirmModal, item);
                        pending.push({ url: statusUrl + data.item.id, item });
                        followTrades();
                    }
                } catch (error) {
                    console.error('Listing error:', error);
                    refuse(['Network error. Please try again.']);
                } finally {
                    sending = false;
                    updateButtons();
                }
            }

            marketForm.addEventListener('submit', e => {
                e.preventDefault();
                if (sending) return;
                const messages = checkMarket();
                showErrors(messages);
                if (!messages.length) listItem(marketForm, '/api/steam/trade-status/db/');
            });

            auctionForm.addEventListener('submit', e => {
                e.preventDefault();
                if (sending || cooldown) return;
                const messages = checkAuction();
                showErrors(messages);
                if (messages.length) return;
                startCooldown();
                listItem(auctionForm, '/api/auction-bot/trade-status/db/');
            });

            // ------------------- Trade result ------------------- //
            const pending = []; // trades without a result yet
            const results = []; // trades with a result the seller has not seen yet
            const resultModals = [acceptedModal, rejectedModal, endedModal];
            const endedTexts = {
                returned: 'was listed and has since been returned to you.',
                delivered: 'was listed and has already been delivered to its buyer.',
                not_found: 'is no longer in our records. Check your trade offers on Steam and your listings before you list it again.'
            };
            let following = false;
            let confirming = null; // the item in the "confirm your trade" dialog
            let declined = null; // the item to retry
            let retryTimer = null;

            function showDialog(modal, item) {
                modal.querySelector('[data-item-name]').textContent = item.fields.name;
                if (!modal.open) modal.showModal();
            }

            // One request every 2 seconds for all trades together, each in turn: the bots share the server's request limit
            async function followTrades() {
                if (following) return;
                following = true;

                while (pending.length) {
                    await new Promise(resolve => setTimeout(resolve, 2000));
                    const trade = pending.shift();
                    let status;
                    try {
                        const response = await fetch(trade.url, { signal: AbortSignal.timeout(10000) });
                        ({ status } = await response.json());
                    } catch (error) {
                        console.error('Polling error:', error);
                    }

                    if (status === 'accepted' || status === 'declined' || Object.hasOwn(endedTexts, status)) {
                        results.push({ status, item: trade.item });
                        if (confirming === trade.item) confirmModal.close();
                        showNextResult();
                    } else {
                        pending.push(trade); // still pending, or no usable answer
                    }
                }

                following = false;
            }

            // One at a time, and not over a form the seller is filling in
            function showNextResult() {
                if (!results.length || [itemModal, ...resultModals].some(modal => modal.open)) return;
                const { status, item } = results.shift();

                if (status === 'accepted') {
                    showDialog(acceptedModal, item);
                } else if (status === 'declined') {
                    declined = item;
                    startRetryCountdown();
                    showDialog(rejectedModal, item);
                } else {
                    document.getElementById('tradeEndedText').textContent = endedTexts[status];
                    showDialog(endedModal, item);
                }
            }

            [itemModal, ...resultModals].forEach(modal => modal.addEventListener('close', showNextResult));

            function startRetryCountdown() {
                const countdownEl = document.getElementById('retryCountdown');
                let countdown = 30;
                retryButton.disabled = true;
                countdownEl.textContent = countdown;

                clearInterval(retryTimer);
                retryTimer = setInterval(() => {
                    countdown--;
                    countdownEl.textContent = countdown;
                    if (countdown === 0) {
                        clearInterval(retryTimer);
                        retryButton.disabled = false;
                    }
                }, 1000);
            }

            retryButton.addEventListener('click', () => {
                rejectedModal.close();
                openItem(declined);
            });

            // Not a full reload, which would stop waiting for other trades
            [acceptedModal, endedModal].forEach(modal => modal.addEventListener('close', () => loadPage(location.href, false)));
        });
    </script>
</x-layout>
