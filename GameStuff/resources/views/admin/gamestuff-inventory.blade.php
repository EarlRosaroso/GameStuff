<x-layout title="User listings - GameStuff">
    <h1>User listings</h1>
    <x-notices />

    <div class="history-filter">
        <div>
            <label class="filter-label" for="search">Search by name or game</label>
            <input type="search" class="filter-input" id="search" autocomplete="off">
        </div>
    </div>

    <x-section-tabs label="Listings" :tabs="collect($sections)->map(fn ($section) => [$section[0], count($section[1])])" />

    @foreach ($sections as $id => [$title, $items])
        <section id="{{ $id }}" @class(['listing-section', 'active' => $loop->first]) aria-labelledby="{{ $id }}Title">
            <div class="listing-header">
                <h2 id="{{ $id }}Title">{{ $title }}</h2>
            </div>

            <div class="items-grid">
                @forelse ($items as $item)
                    @php
                        $isAuction = $item instanceof \App\Models\AuctionItem;
                        $type = $isAuction ? 'auction' : 'market';
                        $unlocked = !$item->trade_locked_until?->isFuture();
                        $status = match (true) {
                            $item->takedown_reason !== null => 'Taken down',
                            $item->is_sold => 'Sold',
                            $isAuction => $unlocked && $item->listing_status == 1 ? 'Active' : 'Inactive',
                            default => $unlocked ? 'Available' : 'Locked',
                        };
                        // All of this ends up in the page source, so never the whole item: it holds the account of the seller
                        $details = [
                            'ID' => $item->id,
                            'Steam asset ID' => $item->steam_asset_id,
                            'Class ID' => $item->classid,
                            'Instance ID' => $item->instanceid,
                            'Bot status' => ucfirst($item->bot_status),
                            'Status' => $status,
                            $isAuction ? 'Starting bid' : 'Price' => number_format(($isAuction ? $item->starting_bid : $item->price) ?? 0) . ' GSCoins',
                            'Listed by' => ($item->user?->username ?? 'Unknown') . " #{$item->user_id}",
                            'Created' => $item->created_at?->format('M j, Y g:i A') ?? 'Unknown',
                            'Updated' => $item->updated_at?->format('M j, Y g:i A') ?? 'Unknown',
                        ];
                    @endphp
                    <article class="item-card">
                        <x-rarity-tile :item="$item" class="item-tile">
                            <x-steam-image :item="$item" />
                            <span class="tag"><x-game-name :appid="$item->appid" /></span>
                        </x-rarity-tile>
                        <h3 class="item-name">{{ $item->name }}</h3>
                        <p>Status: {{ $status }}</p>
                        @if ($item->takedown_reason !== null)
                            <p>Reason: {{ $item->takedown_reason }}</p>
                        @endif
                        <div class="listing-actions">
                            <button type="button" class="btn" data-name="{{ $item->name }}" data-details="{{ json_encode($details) }}">Details</button>
                        </div>
                        @if ($item->can_be_taken_down)
                            <form action="{{ route('admin.listings.take-down', [$type, $item->id]) }}" method="POST" class="stack"
                                data-confirm="Take down {{ $type }} listing #{{ $item->id }} by {{ $details['Listed by'] }}: '{{ $item->name }}'?">
                                @csrf
                                <div>
                                    <label class="filter-label" for="{{ $type }}Reason{{ $item->id }}">Reason</label>
                                    <input type="text" class="filter-input" id="{{ $type }}Reason{{ $item->id }}" name="takedown_reason" maxlength="500" autocomplete="off" required>
                                </div>
                                <button type="submit" class="btn" data-busy="Taking down...">Take down</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="empty-state">
                        <h3>No items</h3>
                        <p>There are no items here right now.</p>
                    </div>
                @endforelse
            </div>
            @if (count($items))
                <div role="status"><p class="empty-state hidden">No items match your search.</p></div>
            @endif
        </section>
    @endforeach

    <x-modal id="details" title="Details">
        <dl class="facts" id="detailsList"></dl>
        <div class="modal-buttons">
            <button type="button" class="modal-btn primary" onclick="this.closest('dialog').close()">OK</button>
        </div>
    </x-modal>

    <script>
        const byId = (id) => document.getElementById(id);

        byId('search').addEventListener('input', () => {
            const search = byId('search').value.trim().toLowerCase();
            document.querySelectorAll('.listing-section').forEach((section) => {
                const shown = [...section.querySelectorAll('.item-card')].filter((card) => {
                    const show = [...card.querySelectorAll('.item-name, .tag')].some((text) => text.textContent.toLowerCase().includes(search));
                    card.classList.toggle('hidden', !show);
                    return show;
                });
                byId(`${section.id}-count`).textContent = shown.length;
                section.querySelector('[role=status] p')?.classList.toggle('hidden', shown.length > 0);
            });
        });

        document.querySelectorAll('[data-details]').forEach((button) => button.addEventListener('click', () => {
            byId('detailsTitle').textContent = button.dataset.name;
            byId('detailsList').replaceChildren(...Object.entries(JSON.parse(button.dataset.details)).map(([label, value]) => {
                const fact = document.createElement('div');
                fact.append(document.createElement('dt'), document.createElement('dd'));
                fact.children[0].textContent = label;
                fact.children[1].textContent = value;
                return fact;
            }));
            byId('details').showModal();
        }));

        document.querySelectorAll('[data-confirm]').forEach((form) => form.addEventListener('submit', (e) => {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        }));
    </script>
    {{-- After the script above: it disables the button of a form that is being sent --}}
    <script src="{{ asset('js/sign-in.js') }}"></script>
</x-layout>
