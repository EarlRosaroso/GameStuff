@props(['item', 'game'])

<p><a href="{{ route(auth()->check() ? 'user.dashboard' : 'home') }}" class="back-link">Back to market</a></p>

<div class="item-view">
    <x-rarity-tile :item="$item" tag="button" type="button" class="item-picture" aria-label="Zoom in on the picture"
        onclick="document.getElementById('imageZoomModal').showModal()">
        <x-steam-image :item="$item" />
        <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M11 5a6 6 0 1 0 0 12 6 6 0 0 0 0-12Zm4.5 10.5L20 20M11 8.5v5M8.5 11h5"/></svg>
    </x-rarity-tile>

    <div class="item-side">
        <h1>{{ $item->name }}</h1>
        {{ $slot }}
    </div>

    <div class="item-facts">
        <dl class="facts">
            <div>
                <dt>Game</dt>
                <dd>{{ $game }}</dd>
            </div>
            <div>
                <dt>Rarity</dt>
                <dd>{{ $item->rarity ?? 'Unknown' }}</dd>
            </div>
            @empty ($seller)
                <div>
                    <dt>Seller</dt>
                    <dd><a href="{{ auth()->check() ? route('profile.public', $item->user->username) : route('login') }}">{{ $item->user->username }}</a></dd>
                </div>
            @endempty
        </dl>
        {{ $seller ?? '' }}

        <h2>Tags</h2>
        <ul class="tags">
            @forelse (array_filter(array_map('trim', explode(',', $item->tags ?? ''))) as $tag)
                <li>{{ $tag }}</li>
            @empty
                <li>None</li>
            @endforelse
        </ul>

        @if ($item->lore)
            <h2>Description</h2>
            <p>{{ $item->lore }}</p>
        @endif
    </div>
</div>

<x-modal id="imageZoomModal" :title="$item->name" class="zoom">
    <x-rarity-tile :item="$item" tag="div" class="item-picture"><x-steam-image :item="$item" /></x-rarity-tile>
    <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Close</button>
</x-modal>
