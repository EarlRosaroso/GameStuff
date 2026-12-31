@php
    $titles = ['market' => 'Market bot', 'auction' => 'Auction bot'];
    $games = [730 => 'Counter-Strike 2', 570 => 'Dota 2'];
@endphp

<x-layout title="Bot inventory - GameStuff">
    <h1>Bot inventory</h1>
    <p class="muted">Only tradable items are shown.</p>

    @if (collect($bots)->flatten(1)->contains('failed', true))
        <div class="notice error" role="alert">
            @foreach ($bots as $bot => $inventory)
                @foreach (array_filter($inventory, fn ($game) => $game['failed']) as $appid => $game)
                    <p>{{ $titles[$bot] }}: we could not load {{ $game['items'] ? 'all' : 'the' }} {{ $games[$appid] }} items from Steam.</p>
                @endforeach
            @endforeach
            <p><a href="{{ route('admin.bot.inventory') }}">Try again</a></p>
        </div>
    @endif

    <x-section-tabs label="Bot" :tabs="collect($bots)->map(fn ($inventory, $bot) => [$titles[$bot], collect($inventory)->sum(fn ($game) => count($game['items']))])" />

    @foreach ($bots as $bot => $inventory)
        <section id="{{ $bot }}" @class(['listing-section', 'active' => $loop->first]) aria-label="{{ $titles[$bot] }}">
            @foreach ($inventory as $appid => ['items' => $items, 'failed' => $failed])
                <div class="listing-header">
                    <h2>{{ $games[$appid] }} ({{ count($items) }})</h2>
                </div>
                @if ($items)
                    <div class="items-grid">
                        @foreach ($items as $item)
                            <article class="item-card">
                                <x-rarity-tile :item="$item" class="item-tile">
                                    <x-steam-image :item="$item" />
                                </x-rarity-tile>
                                <h3 class="item-name">{{ $item->name }}</h3>
                                <div>
                                    <p>Asset ID: {{ $item->assetid }}</p>
                                    <p>Class ID: {{ $item->classid }}</p>
                                    <p>Instance ID: {{ $item->instanceid }}</p>
                                    <p>App ID: {{ $item->appid }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @elseif ($failed)
                    <p class="muted">These items could not be loaded.</p>
                @else
                    <div class="empty-state">
                        <h3>No {{ $games[$appid] }} items</h3>
                        <p>This bot has no tradable {{ $games[$appid] }} items.</p>
                    </div>
                @endif
            @endforeach
        </section>
    @endforeach
</x-layout>
