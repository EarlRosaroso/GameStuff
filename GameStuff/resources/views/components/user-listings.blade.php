@props(['type', 'sections'])

@php
    $isAuction = $type === 'auction';
    $field = $isAuction ? 'starting_bid' : 'price';
    $fieldLabel = $isAuction ? 'Starting bid' : 'Price';
    $updateRoute = $isAuction ? 'user.auction-listings.update-starting-bid' : 'user.market-listings.update-price';
    $returnRoute = $isAuction ? 'auction.return' : 'item.return';

    $empty = [
        'active' => ['No active listings', "You don't have any active listings. List items from your inventory to start selling."],
        'inactive' => ['No inactive listings', "You don't have any inactive listings at the moment."],
        'processing' => ['No items processing', 'All items are either active or inactive.'],
    ];
@endphp

@if (session('success'))
    <p class="notice" role="status">{{ session('success') }}</p>
@endif
@if (session('error') || $errors->any())
    <div class="notice error" role="alert">
        @foreach (session('error') ? [session('error')] : $errors->all() as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif

<x-section-tabs label="Listing status" :tabs="collect($sections)->map(fn ($items, $id) => [ucfirst($id), count($items)])" />

@foreach ($sections as $section => $items)
    <section id="{{ $section }}" @class(['listing-section', 'active' => $loop->first]) aria-labelledby="{{ $section }}Title">
        <div class="listing-header">
            <h2 id="{{ $section }}Title">{{ ucfirst($section) }} listings</h2>
        </div>

        <div class="items-grid">
            @foreach ($items as $item)
                @php
                    $locked = $item->trade_locked_until?->isFuture() ?? false;
                    // The seller of a locked market item can only wait
                    $frozen = $locked && !$isAuction;
                    $takenDown = $item->takedown_reason !== null;
                @endphp
                <article class="item-card" data-item-id="{{ $item->id }}">
                    <x-rarity-tile :item="$item" class="item-tile">
                        <x-steam-image :item="$item" />
                        <span class="tag"><x-game-name :appid="$item->appid" /></span>
                    </x-rarity-tile>
                    <h3 class="item-name">{{ $item->name }}</h3>
                    @if ($item->rarity)
                        <x-rarity-tile :item="$item" tag="p" class="item-rarity">{{ $item->rarity }}</x-rarity-tile>
                    @endif
                    <p class="item-price">
                        {{ $fieldLabel }}
                        <span class="price"><x-coin /><strong class="listing-price">{{ number_format($item->$field ?? 0) }}</strong> <span class="visually-hidden">GSCoins</span></span>
                    </p>
                    <p>Status: {{ $section === 'processing' ? 'Processing' : ucfirst($item->bot_status) }}</p>
                    @if ($item->trade_locked_until)
                        <p @class(['locked' => $locked])>
                            @if ($locked)
                                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M6 11h12v9H6v-9Zm3 0V8a3 3 0 0 1 6 0v3"/></svg>
                            @endif
                            Trade lock: {{ $item->trade_locked_until->format('M j, Y H:i') }}
                        </p>
                    @endif
                    @if ($item->end_time)
                        <p>End time: {{ $item->end_time->format('M j, Y H:i') }}</p>
                    @endif

                    @if ($section === 'processing')
                        <p class="listing-note">This item is currently being processed by the system.</p>
                    @elseif ($item->highest_bidder_id)
                        <p class="listing-note"><strong>Bidding in progress</strong><br>This item has active bids and cannot be modified.</p>
                    @else
                        <div class="listing-actions">
                            @if ($takenDown)
                                <p>Taken down by an admin. Reason: {{ $item->takedown_reason }}</p>
                            @else
                                <form method="POST" action="{{ route($updateRoute, $item->id) }}" class="price-form">
                                    @csrf
                                    @method('PUT')
                                    <label class="filter-label" for="{{ $field }}-{{ $item->id }}">New {{ strtolower($fieldLabel) }}</label>
                                    <input type="number" class="filter-input" id="{{ $field }}-{{ $item->id }}" name="{{ $field }}"
                                        value="{{ $item->$field }}" min="1" required autocomplete="off" @disabled($frozen)>
                                    <button type="submit" class="btn" @disabled($frozen)>Update {{ strtolower($fieldLabel) }}</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route($returnRoute, $item->id) }}" class="return-form">
                                @csrf
                                <button type="submit" class="btn" @disabled($frozen || $locked)>
                                    {{ $locked ? 'Trade locked' : ($section === 'active' ? 'Cancel listing' : 'Return item') }}
                                </button>
                            </form>
                            @if ($isAuction && $section === 'inactive' && !$takenDown)
                                <button type="button" class="btn open-relist-modal" data-item-id="{{ $item->id }}" data-item-name="{{ $item->name }}"
                                    data-starting-bid="{{ $item->starting_bid }}" @disabled($locked)>Relist auction</button>
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach

            <div @class(['empty-state', 'hidden' => count($items)])>
                <h3>{{ $empty[$section][0] }}</h3>
                <p>{{ $empty[$section][1] }}</p>
                @if ($section === 'active')
                    <a href="{{ route('steam.inventory') }}" class="btn primary">View inventory</a>
                @endif
            </div>
        </div>
    </section>
@endforeach

<x-modal id="returnModal" title="Return this item?">
    <p>Are you sure you want to return <strong id="returnItemName"></strong> to your Steam inventory?</p>
    <div class="modal-buttons">
        <button type="button" class="modal-btn primary" id="confirmReturn">Return item</button>
        <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Keep listing</button>
    </div>
</x-modal>

<x-modal id="resultModal" title="Success">
    <p id="resultMessage"></p>
    <div class="modal-buttons">
        <button type="button" class="modal-btn primary" onclick="this.closest('dialog').close()">OK</button>
    </div>
</x-modal>

@if ($isAuction)
    <x-modal id="relistModal" title="Relist auction">
        <p id="relistItemName"></p>
        <form id="relistForm" class="stack" method="POST" action="">
            @csrf
            <input type="hidden" name="item_id">
            <div>
                <label class="filter-label" for="startingBid"><x-coin /> Starting bid in GSCoins</label>
                <input type="number" class="filter-input" name="starting_bid" id="startingBid" min="1" step="1" required>
            </div>
            <div>
                <label class="filter-label" for="endTime">Auction end time</label>
                <input type="datetime-local" class="filter-input" name="end_time" id="endTime" required aria-describedby="endTimeHint">
                <p class="muted" id="endTimeHint">At least 24 hours from now, in {{ config('app.timezone') }} time.</p>
            </div>
            <div class="modal-buttons">
                <button type="submit" class="modal-btn primary" autocomplete="off">Relist</button>
                <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
            </div>
        </form>
    </x-modal>
@endif

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const returnModal = document.getElementById('returnModal');
        const confirmReturn = document.getElementById('confirmReturn');
        const resultModal = document.getElementById('resultModal');
        let returnForm = null;

        function showResult(title, message) {
            document.getElementById('resultModalTitle').textContent = title;
            document.getElementById('resultMessage').textContent = message;
            if (!resultModal.open) resultModal.showModal();
        }

        // Sends the form once and returns the server's answer, or undefined after showing what went wrong
        async function send(form, button, busyText) {
            const text = button.textContent;
            button.disabled = true;
            button.textContent = busyText;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form)
                });
                const data = await response.json();
                if (response.ok && data.success) return data;
                showResult('Error', data.message || 'Something went wrong. Please try again.');
            } catch (error) {
                console.error('Listing request error:', error);
                showResult('Error', 'Network error. Please try again.');
            } finally {
                button.disabled = false;
                button.textContent = text;
            }
        }

        document.querySelectorAll('.price-form').forEach(form => form.addEventListener('submit', async e => {
            e.preventDefault();
            const button = form.querySelector('[type="submit"]');
            if (button.disabled) return;

            const data = await send(form, button, 'Updating...');
            if (!data) return;
            const card = form.closest('.item-card');
            card.querySelector('.listing-price').textContent = Number(data.data.{{ $field }}).toLocaleString('en-US');
            card.querySelector('.open-relist-modal')?.setAttribute('data-starting-bid', data.data.{{ $field }});
            showResult('Success', data.message);
        }));

        document.querySelectorAll('.return-form').forEach(form => form.addEventListener('submit', e => {
            e.preventDefault();
            returnForm = form;
            document.getElementById('returnItemName').textContent = form.closest('.item-card').querySelector('.item-name').textContent;
            returnModal.showModal();
        }));

        confirmReturn.addEventListener('click', async () => {
            const form = returnForm;
            const data = await send(form, confirmReturn, 'Returning...');
            returnModal.close();
            if (!data) return;

            const section = form.closest('.listing-section');
            form.closest('.item-card').remove();
            const left = section.querySelectorAll('.item-card').length;
            document.getElementById(`${section.id}-count`).textContent = left;
            section.querySelector('.empty-state').classList.toggle('hidden', left > 0);
            showResult('Success', data.message);
        });
        @if ($isAuction)

        const relistModal = document.getElementById('relistModal');
        const relistForm = document.getElementById('relistForm');

        document.querySelectorAll('.open-relist-modal').forEach(button => button.addEventListener('click', () => {
            const { itemId, itemName, startingBid } = button.dataset;
            document.getElementById('relistItemName').textContent = itemName;
            relistForm.action = `/user/auction/relist/${itemId}`;
            relistForm.elements.item_id.value = itemId;
            relistForm.elements.starting_bid.value = startingBid;

            // On the server's clock, because the server reads the value in its own timezone.
            // The 10 minutes leave time to fill in the form.
            const serverOffset = {{ now()->offset * 1000 }};
            const end = new Date(Date.now() + serverOffset + (24 * 60 + 10) * 60000).toISOString().slice(0, 16);
            relistForm.elements.end_time.min = end;
            relistForm.elements.end_time.value = end;

            relistModal.showModal();
        }));

        relistForm.addEventListener('submit', () => {
            relistForm.querySelector('[type="submit"]').disabled = true;
        });
        @endif
    });
</script>
