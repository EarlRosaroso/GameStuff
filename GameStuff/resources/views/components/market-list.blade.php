@props(['name', 'pages', 'total', 'filters'])

{{-- One list of the market with its filter dialog. $filters is a MarketFilters, $total counts the items without filters --}}
@php
    $prefix = $filters->prefix;
    $title = match (true) {
        !$filters->active() => $name,
        $pages->total() === 0 => 'No ' . lcfirst($name) . ' match your filters',
        default => "{$name} (" . number_format($pages->total()) . ' of ' . number_format($total) . ')',
    };
    $selects = [
        'game' => ['Game', $filters->game, ['' => 'All games'] + $filters::GAMES],
        'type' => ['Item type', $filters->type, ['' => 'All items'] + $filters::TYPES],
        'sort' => ['Sort by', $filters->sort, $filters::SORTS],
    ];
    if ($prefix) {
        unset($selects['type']); // this page has a list for each type
    }
@endphp

<div class="listing-header">
    <h2 class="section-title">{{ $title }}</h2>
    <div class="button-row">
        @if ($filters->active())
            <a class="btn" href="{{ $filters->clearUrl() }}">Clear filters</a>
        @endif
        <button type="button" class="filter-modal-btn" aria-haspopup="dialog" onclick="document.getElementById('{{ $prefix }}filters').showModal()">Filter and sort</button>
    </div>
</div>

{{ $slot }}

@if ($filters->search !== '')
    <p class="recommendation-summary">Names with "{{ $filters->search }}"</p>
@endif

<div class="items-grid">
    @forelse ($pages as $item)
        <x-item-card :item="$item" />
    @empty
        <div class="empty-state">
            <h3>No items found</h3>
            <p>{{ $filters->active() ? 'Change or clear the filters to see more items.' : 'There are no items available at the moment. Check back later!' }}</p>
        </div>
    @endforelse
</div>

<x-page-links :pages="$pages" />

<x-modal :id="$prefix . 'filters'" :title="'Filter and sort ' . lcfirst($name)">
    <form class="stack" id="{{ $prefix }}filterForm" method="GET" action="{{ request()->url() }}#{{ $filters->section }}" autocomplete="off">
        @foreach ($selects as $field => [$label, $chosen, $options])
            <div>
                <label class="filter-label" for="{{ $prefix . $field }}">{{ $label }}</label>
                <select class="filter-select" id="{{ $prefix . $field }}" name="{{ $prefix . $field }}">
                    @foreach ($options as $value => $text)
                        <option value="{{ $value }}" @selected($chosen === (string) $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div>
            <label class="filter-label" for="{{ $prefix }}price">Price range (e.g. 1-100)</label>
            <input type="text" class="filter-input" id="{{ $prefix }}price" name="{{ $prefix }}price" value="{{ $filters->price }}" placeholder="Min - Max">
        </div>
        @if ($prefix)
            <input type="hidden" name="{{ $prefix }}search" value="{{ $filters->search }}">
            {{-- The other list keeps its filters and its page --}}
            @foreach (request()->query() as $key => $value)
                @if (is_string($value) && !Str::startsWith($key, $prefix))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
        @endif
        <div class="modal-buttons">
            <button type="submit" class="modal-btn primary">Apply filters</button>
            <a class="modal-btn secondary" href="{{ $filters->clearUrl() }}">Reset filters</a>
            <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
        </div>
    </form>
</x-modal>
