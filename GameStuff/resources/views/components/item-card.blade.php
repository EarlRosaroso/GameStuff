@props(['item', 'endingSoon' => false])

@php
    $isAuction = $item instanceof \App\Models\AuctionItem;
    $needsLogin = $isAuction && auth()->guest();

    $url = $needsLogin ? route('login') : route($isAuction ? 'user.view-auction-item' : 'user.view-item', [
        'appid' => $item->appid,
        'classid' => $item->classid,
        'instanceid' => $item->instanceid,
        'assetid' => $item->steam_asset_id,
    ]);

    $game = [570 => 'Dota 2', 730 => 'Counter-Strike 2'][$item->appid] ?? 'Unknown Game';
@endphp

@if ($endingSoon)
    @php
        $hasBid = (bool) $item->highest_bidder_id; // current_bid starts out as the starting bid
    @endphp
    <x-rarity-tile :item="$item" tag="a" :href="$url" class="ending-item">
        <span>
            <span class="ending-time">Ends in <x-time-left :end="$item->end_time" /></span>
            <strong>{{ $item->name }}</strong>
            {{ $hasBid ? 'Bid' : 'Starting bid' }} {{ number_format($hasBid ? $item->current_bid : $item->starting_bid) }}
        </span>
        <span class="ending-image"><x-steam-image :item="$item" /></span>
    </x-rarity-tile>
@else
<div class="item-card"
    data-appid="{{ $item->appid }}"
    data-type="{{ $isAuction ? 'auction' : 'market' }}"
    data-price="{{ $isAuction ? $item->starting_bid : $item->price }}"
    data-name="{{ strtolower($item->name) }}"
    data-created="{{ $item->created_at->timestamp }}">
    <a href="{{ $url }}" class="item-link" @if ($needsLogin) onclick="showGuestLoginModal(); return false" @endif>
        <x-rarity-tile :item="$item" class="item-tile">
            <x-steam-image :item="$item" />
        </x-rarity-tile>
        <h3 class="item-name">{{ $item->name }}</h3>
    </a>
    <p>{{ $game }}@if ($item->rarity), {{ $item->rarity }}@endif</p>
    <p class="item-price">
        {{ $isAuction ? 'Starting bid' : 'Price' }}
        <strong>{{ number_format($isAuction ? $item->starting_bid : $item->price) }}</strong> GSCoins
    </p>
    <p>
        @if ($isAuction)
            Auction ends: {{ $item->end_time?->format('F j, Y, g:i a') ?? 'N/A' }}
        @else
            Listed on: {{ $item->trade_locked_until?->format('F j, Y, g:i a') ?? 'N/A' }}
        @endif
    </p>
    <p>
        Listed by:
        @guest
            <a href="{{ route('login') }}" onclick="showGuestLoginModal(); return false">{{ $item->user->username }}</a>
        @else
            <a href="{{ route('profile.public', $item->user->username) }}">{{ $item->user->username }}</a>
        @endguest
    </p>
    @guest
        <p>Sign in to {{ $isAuction ? 'place bid' : 'purchase' }}</p>
    @endguest
</div>
@endif
