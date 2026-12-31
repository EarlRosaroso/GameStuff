<x-layout title="User transactions - GameStuff">
    <h1>User transactions</h1>

    <nav class="nav-row" aria-label="Type of transaction">
        @foreach ($counts as $name => $count)
            <a class="nav-btn" href="{{ route('admin.user-transactions.index', ['type' => $name]) }}"
                @if ($name === $type) aria-current="page" @endif>{{ ucfirst($name) }} ({{ number_format($count) }})</a>
        @endforeach
    </nav>

    <div class="totals">
        <div>
            <span class="muted">Completed {{ $type }} trades</span>
            <strong class="stat-value">{{ number_format($counts[$type]) }}</strong>
        </div>
        <div>
            <span class="muted">Total coins traded</span>
            <strong class="stat-value"><x-coin :amount="$totals->coins ?? 0" /></strong>
        </div>
        <div>
            <span class="muted">Average price</span>
            <strong class="stat-value"><x-coin :amount="$totals->average ?? 0" /></strong>
            Highest price: <x-coin :amount="$totals->highest ?? 0" />
        </div>
        <div>
            <p class="muted">Top seller, by coins sold</p>
            <p>
                @if ($topSeller)
                    <a href="{{ route('profile.public', $topSeller->username) }}">{{ $topSeller->username }}</a>
                @else
                    None
                @endif
            </p>
            <p class="muted">Top game, by trades</p>
            <p>@if ($topGame) <x-game-name :appid="$topGame" /> @else None @endif</p>
        </div>
    </div>
    <p class="muted">Completed trades only.</p>

    @if ($transactions->isEmpty())
        <div class="empty-state">
            <h2>{{ $transactions->total() ? 'This page does not exist' : "No {$type} transactions" }}</h2>
            <p>{{ $transactions->total() ? 'There are fewer pages of transactions.' : "No {$type} trade is completed yet." }}</p>
            @if ($transactions->total())
                <a class="btn" href="{{ $transactions->url(1) }}">Go to the first page</a>
            @endif
        </div>
    @else
        <table class="data-table stacked" id="transactions">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Item</th>
                    <th scope="col">Game</th>
                    <th scope="col">Buyer</th>
                    <th scope="col">Seller</th>
                    <th scope="col">Price</th>
                    <th scope="col">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactions as $trade)
                    @php $item = $trade->$itemRelation; @endphp
                    <tr>
                        <td data-label="ID">#{{ $trade->id }}</td>
                        <td data-label="Item"><strong>{{ $item->name ?? 'Item deleted' }}</strong></td>
                        <td data-label="Game"><x-game-name :appid="$item?->appid" /></td>
                        @foreach (['Buyer' => $trade->buyer, 'Seller' => $trade->seller] as $label => $person)
                            <td data-label="{{ $label }}">
                                @if ($person)
                                    <a href="{{ route('profile.public', $person->username) }}">{{ $person->username }}</a>
                                @else
                                    Unknown
                                @endif
                            </td>
                        @endforeach
                        <td data-label="Price"><x-coin :amount="$trade->price" /></td>
                        <td data-label="Date">{{ $trade->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <x-page-links :pages="$transactions" />
    @endif
</x-layout>
