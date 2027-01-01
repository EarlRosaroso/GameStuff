@props(['item', 'game'])

<p><a href="{{ route(auth()->check() ? 'user.dashboard' : 'home') }}" class="back-link">Back to market</a></p>

<div class="item-view">
    <x-rarity-tile :item="$item" tag="button" type="button" class="item-picture" aria-label="Zoom in on the picture"
        onclick="document.getElementById('imageZoomModal').showModal()">
        <x-steam-image :item="$item" />
        <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M11 5a6 6 0 1 0 0 12 6 6 0 0 0 0-12Zm4.5 10.5L20 20M11 8.5v5M8.5 11h5"/></svg>
    </x-rarity-tile>

    <div class="item-side">
        <div class="panel item-main">
            <div class="item-head">
                <h1 @class(['long-name' => Str::length($item->name) > 30])>{{ str_replace(' | ', "\u{A0}| ", $item->name) }}</h1>
                <dl>
                    <dt class="visually-hidden">Game</dt>
                    <dd>{{ $game }}</dd>
                    <dt class="visually-hidden">Rarity</dt>
                    <x-rarity-tile :item="$item" tag="dd" class="item-rarity">{{ $item->rarity ?? 'Unknown' }}</x-rarity-tile>
                </dl>
            </div>
            <x-watch-button :item="$item" />
            {{ $slot }}
        </div>
        <div class="panel">
            @isset ($seller)
                {{ $seller }}
            @else
                <div class="seller">
                    <x-avatar :user="$item->user" class="icon-btn" />
                    <div>
                        <p class="muted">Seller</p>
                        <a href="{{ auth()->check() ? route('profile.public', $item->user->username) : route('login') }}">{{ $item->user->username }}</a>
                    </div>
                </div>
            @endisset
            @if (auth()->check() && auth()->id() != $item->user_id)
                <a class="btn" href="{{ route('user.message', $item->user_id) }}">Message seller</a>
            @endif
        </div>
    </div>

    <div class="panel item-facts">
        <h2>Item details</h2>
        <dl class="facts">
            {{ $facts }}
            <div class="wide">
                <dt>Tags</dt>
                <dd>
                    <ul class="tags">
                        @forelse (array_filter(array_map('trim', explode(',', $item->tags ?? ''))) as $tag)
                            <li>{{ $tag }}</li>
                        @empty
                            <li>None</li>
                        @endforelse
                    </ul>
                </dd>
            </div>
            @if ($item->lore)
                <div class="wide">
                    <dt>Description</dt>
                    <dd>{{ $item->lore }}</dd>
                </div>
            @endif
        </dl>
    </div>

    {{ $bids ?? '' }}
</div>

<x-modal id="imageZoomModal" :title="$item->name" class="zoom">
    <x-rarity-tile :item="$item" tag="div" class="item-picture"><x-steam-image :item="$item" /></x-rarity-tile>
    <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Close</button>
</x-modal>
