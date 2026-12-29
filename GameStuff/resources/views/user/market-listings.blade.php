<x-layout title="My Listings - GameStuff">
    <h1>My listings</h1>
    <p class="muted">Manage your active and inactive marketplace listings.</p>

    <x-user-listings type="market" :sections="['active' => $activeItems, 'inactive' => $inactiveItems]" />
</x-layout>
