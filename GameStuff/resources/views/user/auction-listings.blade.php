<x-layout title="My auctions - GameStuff">
    <h1>My auctions</h1>

    <x-user-listings type="auction" :sections="['active' => $activeItems, 'inactive' => $inactiveItems, 'processing' => $processingItems]" />
</x-layout>
