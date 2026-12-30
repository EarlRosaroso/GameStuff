@props(['type', 'transactions', 'filter'])

@php
    $isAuction = $type === 'auction';
    $purchased = $transactions->where('buyer_id', auth()->id());
    $sold = $transactions->where('seller_id', auth()->id());

    // The market totals include pending trades, the auction totals do not
    $counted = fn ($items) => $isAuction ? $items->where('status', 'completed') : $items;
    $countedPurchased = $counted($purchased);
    $countedSold = $counted($sold);

    $sections = [
        'purchased' => [
            'title' => $isAuction ? 'Auctions won' : 'Purchased items',
            'items' => $purchased,
            'person' => 'seller',
            'empty' => $isAuction ? "You haven't won any auctions yet. Start bidding to see your purchases here." : "You haven't purchased any items yet. Start buying to see your purchases here.",
        ],
        'sold' => [
            'title' => 'Sold items',
            'items' => $sold,
            'person' => 'buyer',
            'empty' => "You haven't sold any items yet. List items for sale to see your sales here.",
        ],
    ];

    // The server reads every other filter as Dota 2
    $filter = in_array($filter, ['all', 'cs2']) ? $filter : 'dota2';
@endphp

@if ($transactions->isNotEmpty())
    <div class="totals">
        <div>
            <span class="muted">{{ $sections['purchased']['title'] }}</span>
            <strong class="stat-value">{{ number_format($countedPurchased->count()) }}</strong>
            <p><x-coin /> {{ number_format($countedPurchased->sum('price')) }} GSCoins spent</p>
        </div>
        <div>
            <span class="muted">Sold items</span>
            <strong class="stat-value">{{ number_format($countedSold->count()) }}</strong>
            <p><x-coin /> {{ number_format($countedSold->sum('price')) }} GSCoins earned</p>
        </div>
        <div>
            <span class="muted">Average purchase</span>
            <strong class="stat-value"><x-coin :amount="$countedPurchased->avg('price') ?? 0" /></strong>
            <p>Average sale: <x-coin :amount="$countedSold->avg('price') ?? 0" /></p>
        </div>
    </div>
    <div class="listing-header">
        <p class="muted">{{ $isAuction ? 'These totals count completed trades only.' : 'These totals include pending trades.' }}</p>
        <a href="{{ route("user.{$type}-statistics") }}" class="btn">View statistics</a>
    </div>
@endif

<div class="history-filter">
    @if ($transactions->isNotEmpty())
        <x-section-tabs label="Bought or sold" :tabs="collect($sections)->map(fn ($section) => [$section['title'], count($section['items'])])" />
    @endif
    <div>
        <label class="filter-label" for="filter">Filter by game</label>
        <select id="filter" class="filter-select" autocomplete="off">
            <option value="all" @selected($filter === 'all')>All games</option>
            <option value="cs2" @selected($filter === 'cs2')>Counter-Strike 2</option>
            <option value="dota2" @selected($filter === 'dota2')>Dota 2</option>
        </select>
    </div>
</div>

@if ($transactions->isEmpty())
    <div class="empty-state">
        <h2>{{ $filter === 'all' ? "No {$type} history" : 'No items for this game' }}</h2>
        <p>You don't have any transactions{{ $filter === 'all' ? '' : ' for this game' }} yet. Start trading to see your history here.</p>
        <a href="{{ route('user.dashboard') }}" class="btn primary">Start trading</a>
    </div>
@else
    @foreach ($sections as $id => $section)
        <section id="{{ $id }}" @class(['listing-section', 'active' => $loop->first]) aria-label="{{ $section['title'] }}">
            @if ($section['items']->isEmpty())
                <div class="empty-state">
                    <h2>No {{ strtolower($section['title']) }}</h2>
                    <p>{{ $section['empty'] }}</p>
                </div>
            @else
                <table class="data-table stacked">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Rarity</th>
                            <th scope="col">Game</th>
                            <th scope="col">Price</th>
                            <th scope="col">{{ ucfirst($section['person']) }}</th>
                            <th scope="col">Date</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($section['items'] as $trade)
                            @php
                                $item = $isAuction ? $trade->auctionItem : $trade->item;
                                $person = $trade->{$section['person']};
                            @endphp
                            <tr data-game="{{ [730 => 'cs2', 570 => 'dota2'][$item?->appid] ?? '' }}" data-status="{{ $trade->status }}">
                                <td data-label="Item">
                                    <div class="trade-item">
                                        @if ($item)
                                            <x-rarity-tile :item="$item" class="thumb"><x-steam-image :item="$item" /></x-rarity-tile>
                                        @endif
                                        <strong>{{ $item->name ?? 'Item deleted' }}</strong>
                                    </div>
                                </td>
                                <td data-label="Rarity">
                                    @if ($item)
                                        <x-rarity-tile :item="$item" class="rarity-label">{{ $item->rarity ?? 'Unknown' }}</x-rarity-tile>
                                    @endif
                                </td>
                                <td data-label="Game"><x-game-name :appid="$item?->appid" /></td>
                                <td data-label="Price"><x-coin :amount="$trade->price ?? 0" /></td>
                                <td data-label="{{ ucfirst($section['person']) }}">
                                    @if ($person)
                                        <a href="{{ route('profile.public', $person->username) }}">{{ $person->username }}</a>
                                    @else
                                        Unknown {{ $section['person'] }}
                                    @endif
                                </td>
                                <td data-label="Date">{{ $trade->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                                <td data-label="Status">{{ ucfirst($trade->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="empty-state hidden">No {{ strtolower($section['title']) }} for this game.</p>
            @endif
        </section>
    @endforeach
@endif

<script>
    document.getElementById('filter').addEventListener('change', e => {
        const game = e.target.value;

        // The page was opened with a filter, so the server left the other game out
        if (@json($filter !== 'all')) {
            location.search = `?filter=${game}`;
            return;
        }

        document.querySelectorAll('.data-table').forEach(table => {
            let count = 0;
            table.querySelectorAll('tbody tr').forEach(row => {
                const show = game === 'all' || row.dataset.game === game;
                row.classList.toggle('hidden', !show);
                count += show;
            });
            table.classList.toggle('hidden', count === 0);
            table.nextElementSibling.classList.toggle('hidden', count > 0);
            document.getElementById(`${table.parentElement.id}-count`).textContent = count;
        });
    });
</script>
