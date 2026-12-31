<x-layout title="My listings - GameStuff">
    <h1>My listings</h1>

    <x-user-listings type="market" :sections="['active' => $activeItems, 'inactive' => $inactiveItems]" />
</x-layout>
