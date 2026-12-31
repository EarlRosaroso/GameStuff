<x-layout title="Auction history - GameStuff">
    <h1>Auction history</h1>

    <x-trade-history type="auction" :transactions="$auctiontransactions" :filter="$filter" />
</x-layout>
