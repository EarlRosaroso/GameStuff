@props(['item', 'tag' => 'span'])

@php
    // The rarity column holds Steam's type text, like "★ Covert Knife" or "Mythical Wearable".
    // White text on these colors has a contrast of at least 4.5:1
    $rarityColors = [
        'Covert' => '#d03a45', 'Extraordinary' => '#d03a45', 'Master' => '#d03a45', 'Ancient' => '#d03a45',
        'Classified' => '#b93ca5', 'Exotic' => '#b93ca5', 'Superior' => '#b93ca5', 'Legendary' => '#b93ca5',
        'Restricted' => '#8453dc', 'Remarkable' => '#8453dc', 'Exceptional' => '#8453dc', 'Mythical' => '#8453dc',
        'Mil-Spec' => '#3f6fd6', 'High Grade' => '#3f6fd6', 'Distinguished' => '#3f6fd6', 'Rare' => '#3f6fd6',
        'Industrial' => '#3a78ab', 'Uncommon' => '#3a78ab',
        'Contraband' => '#96690f', 'Immortal' => '#96690f',
        'Arcana' => '#587f22',
    ];
    $color = collect($rarityColors)->first(fn ($color, $word) => Str::contains($item->rarity ?? '', $word, true), '#6a5f70');
@endphp

<{{ $tag }} {{ $attributes }} style="--rarity: {{ $color }}">{{ $slot }}</{{ $tag }}>
