@props(['item'])

@php
    $image = 'economy/image/' . $item->icon_url;
@endphp

@once
    <script>
        function handleImageError(img) {
            const next = ['fallback1', 'fallback2', 'fallback3'].find(key => img.dataset[key]);
            if (next) {
                img.src = img.dataset[next];
                delete img.dataset[next]; // each address is tried once
            } else {
                img.onerror = null;
                img.className = 'item-image';
                img.src = @json(asset('no-picture.svg'));
            }
        }
    </script>
@endonce

@if ($item->icon_url || $item->full_icon_url)
    {{-- Dota 2 pictures come with a background --}}
    <img loading="lazy" src="https://steamcommunity-a.akamaihd.net/{{ $image }}"
        alt=""
        @class(['item-image', 'item-image-full' => $item->appid == 570])
        data-fallback1="https://community.cloudflare.steamstatic.com/{{ $image }}"
        data-fallback2="http://cdn.steamcommunity.com/{{ $image }}"
        data-fallback3="{{ $item->full_icon_url }}"
        onerror="handleImageError(this)">
@else
    <img src="{{ asset('no-picture.svg') }}" alt="" class="item-image">
@endif
