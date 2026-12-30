@props(['item', 'endingSoon' => false, 'large' => false])

@php
    $isAuction = $item instanceof \App\Models\AuctionItem;
    $needsLogin = $isAuction && auth()->guest();

    $url = $needsLogin ? route('login') : route($isAuction ? 'user.view-auction-item' : 'user.view-item', [
        'appid' => $item->appid,
        'classid' => $item->classid,
        'instanceid' => $item->instanceid,
        'assetid' => $item->steam_asset_id,
    ]);
@endphp

@if ($endingSoon)
    @php
        $hasBid = (bool) $item->highest_bidder_id; // current_bid starts out as the starting bid
        $bidLabel = $hasBid ? 'Current bid' : 'Starting bid';
        $bid = number_format($hasBid ? $item->current_bid : $item->starting_bid);
        $game = [570 => 'Dota 2', 730 => 'Counter-Strike 2'][$item->appid] ?? 'Unknown Game';
    @endphp
    @if ($large)
        <x-rarity-tile :item="$item" tag="article" class="feature">
            <span class="tag">Auction ending soon</span>
            <x-steam-image :item="$item" />
            <h2 @class(['long-name' => Str::length($item->name) > 30])>{{ str_replace(' | ', "\u{A0}| ", $item->name) }}</h2>
            <p>{{ $game }}@if ($item->rarity), {{ $item->rarity }}@endif</p>
            <div class="feature-bid">
                <div>
                    {{ $bidLabel }}
                    <strong class="price"><x-coin />{{ $bid }} <span class="visually-hidden">GSCoins</span></strong>
                </div>
                <div>
                    Ends in
                    <strong class="feature-time"><x-time-left :end="$item->end_time" /></strong>
                </div>
                <a href="{{ $url }}" class="btn">Place a bid</a>
            </div>
        </x-rarity-tile>
    @else
        <x-rarity-tile :item="$item" tag="a" :href="$url" class="ending-item">
            <span>Ends in <x-time-left :end="$item->end_time" /></span>
            <strong class="ending-name">{{ $item->name }}</strong>
            <span>
                {{ $bidLabel }}
                <strong class="price"><x-coin />{{ $bid }} <span class="visually-hidden">GSCoins</span></strong>
            </span>
            <x-steam-image :item="$item" />
        </x-rarity-tile>
    @endif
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
            <span class="tag">{{ [570 => 'Dota 2', 730 => 'CS2'][$item->appid] ?? 'Unknown Game' }}</span>
        </x-rarity-tile>
        <h3 class="item-name">{{ $item->name }}</h3>
    </a>
    @if ($item->rarity)
        <x-rarity-tile :item="$item" tag="p" class="item-rarity">{{ $item->rarity }}</x-rarity-tile>
    @endif
    <p>
        @if ($isAuction)
            Ends {{ $item->end_time?->format('M j, Y, g:i a') ?? 'N/A' }}
        @else
            Listed {{ $item->trade_locked_until?->format('M j, Y') ?? 'N/A' }}
        @endif
    </p>
    @guest
        <p>Sign in to {{ $isAuction ? 'place bid' : 'purchase' }}</p>
    @endguest
    <div class="item-footer">
        <p>
            @if ($isAuction)
                Starting bid
            @endif
            <strong class="price"><x-coin />{{ number_format($isAuction ? $item->starting_bid : $item->price) }} <span class="visually-hidden">GSCoins</span></strong>
        </p>
        <a class="item-seller" href="{{ auth()->guest() ? route('login') : route('profile.public', $item->user->username) }}"
            @guest onclick="showGuestLoginModal(); return false" @endguest>
            <span class="avatar" aria-hidden="true">{{ Str::upper(Str::substr($item->user->username, 0, 1)) }}</span>
            <span class="visually-hidden">Listed by:</span>
            {{ $item->user->username }}
        </a>
    </div>
</div>
@endif
