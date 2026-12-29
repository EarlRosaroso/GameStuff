@props(['item', 'tag' => 'span'])

@php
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

<{{ $tag }} {{ $attributes }} style="background: {{ $color }}">{{ $slot }}</{{ $tag }}>
