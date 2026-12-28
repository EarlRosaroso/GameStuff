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

    // The rarity column holds Steam's type text, like "★ Covert Knife" or "Mythical Wearable"
    $rarityColors = [
        'Covert' => '#a03038', 'Extraordinary' => '#a03038', 'Master' => '#a03038', 'Ancient' => '#a03038',
        'Classified' => '#8c2f7c', 'Exotic' => '#8c2f7c', 'Superior' => '#8c2f7c', 'Legendary' => '#8c2f7c',
        'Restricted' => '#6242a8', 'Remarkable' => '#6242a8', 'Exceptional' => '#6242a8', 'Mythical' => '#6242a8',
        'Mil-Spec' => '#2f5aa8', 'High Grade' => '#2f5aa8', 'Distinguished' => '#2f5aa8', 'Rare' => '#2f5aa8',
        'Industrial' => '#3d6a94', 'Uncommon' => '#3d6a94',
        'Contraband' => '#8d6413', 'Immortal' => '#8d6413',
        'Arcana' => '#4f7423',
    ];
    $color = collect($rarityColors)->first(fn ($color, $word) => Str::contains($item->rarity ?? '', $word, true), '#4a434d');
@endphp

@if ($endingSoon)
    @php
        $minutes = max(1, now()->diffInMinutes($item->end_time));
        $hours = intdiv($minutes, 60);
        $timeLeft = $hours >= 24 ? intdiv($hours, 24) . 'd ' . $hours % 24 . 'h' : $hours . 'h ' . $minutes % 60 . 'm';
        $hasBid = (bool) $item->highest_bidder_id; // current_bid starts out as the starting bid
    @endphp
    <a href="{{ $url }}" class="ending-item" style="background: {{ $color }}">
        <span>
            <span class="ending-time">Ends in {{ $timeLeft }}</span>
            <strong>{{ $item->name }}</strong>
            {{ $hasBid ? 'Bid' : 'Starting bid' }} {{ number_format($hasBid ? $item->current_bid : $item->starting_bid) }}
        </span>
        <span class="ending-image"><x-steam-image :item="$item" /></span>
    </a>
@else
<div class="item-card"
    data-appid="{{ $item->appid }}"
    data-type="{{ $isAuction ? 'auction' : 'market' }}"
    data-price="{{ $isAuction ? $item->starting_bid : $item->price }}"
    data-name="{{ strtolower($item->name) }}"
    data-created="{{ $item->created_at->timestamp }}">
    <a href="{{ $url }}" class="item-link" @if ($needsLogin) onclick="showGuestLoginModal(); return false" @endif>
        <span class="item-tile" style="background: {{ $color }}">
            <x-steam-image :item="$item" />
        </span>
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
