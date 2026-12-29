<x-layout title="GameStuff - Auction History">
    <h1>Auction history</h1>

    <x-trade-history type="auction" :transactions="$auctiontransactions" :filter="$filter" />
</x-layout>
