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
                img.src = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="160" height="80"><text x="50%" y="50%" dy=".35em" fill="#fff" font-family="sans-serif" font-size="16" text-anchor="middle">No image</text></svg>');
            }
        }
    </script>
@endonce

<img src="https://steamcommunity-a.akamaihd.net/{{ $image }}"
    alt=""
    class="item-image"
    data-fallback1="https://community.cloudflare.steamstatic.com/{{ $image }}"
    data-fallback2="http://cdn.steamcommunity.com/{{ $image }}"
    data-fallback3="{{ $item->full_icon_url }}"
    onerror="handleImageError(this)">
