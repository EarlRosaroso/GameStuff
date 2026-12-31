<x-layout title="Market history - GameStuff">
    <h1>Market history</h1>

    <x-trade-history type="market" :transactions="$transactions" :filter="$filter" />
</x-layout>
