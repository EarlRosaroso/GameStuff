<x-layout title="My auction listings - GameStuff">
    <h1>My auction listings</h1>
    <p class="muted">Manage your active, inactive and processing auction listings.</p>

    <x-user-listings type="auction" :sections="['active' => $activeItems, 'inactive' => $inactiveItems, 'processing' => $processingItems]" />
</x-layout>
