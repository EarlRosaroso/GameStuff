@props(['type', 'stats'])

@php
    $bought = $stats['purchased'];
    $sold = $stats['sold'];
    $net = $sold['total_earned'] - $bought['total_spent'];

    // For each group: label => [items bought, items sold], and for the months also [coins spent, coins earned]
    $pairs = fn ($purchased, $soldItems) => collect($purchased)->keys()->merge(collect($soldItems)->keys())->unique()
        ->mapWithKeys(fn ($key) => [$key => [$purchased[$key] ?? 0, $soldItems[$key] ?? 0]]);

    $prices = $pairs($bought['price_ranges'], $sold['price_ranges']);

    // The market page counts by app id, the auction page by name
    $games = $pairs($bought['game_distribution'], $sold['game_distribution'])
        ->mapWithKeys(fn ($counts, $game) => [[730 => 'Counter-Strike 2', 570 => 'Dota 2', 'Unknown' => 'Unknown Game'][$game] ?? $game => $counts]);

    $boughtSoFar = $soldSoFar = 0;
    $months = $pairs($bought['monthly_data'], $sold['monthly_data'])->sortKeys()
        ->mapWithKeys(function ($data, $month) use (&$boughtSoFar, &$soldSoFar) {
            [$purchased, $soldItems] = $data;

            // The ! sets the day to 1: without it, February read on the 30th turns into March
            return [\Carbon\Carbon::createFromFormat('!Y-m', $month)->format('M Y') => [
                'items' => [$purchased['count'] ?? 0, $soldItems['count'] ?? 0],
                'coins' => [$purchased['total'] ?? 0, $soldItems['total'] ?? 0],
                'running' => [$boughtSoFar += $purchased['count'] ?? 0, $soldSoFar += $soldItems['count'] ?? 0],
            ]];
        });

    $charts = [
        'monthlyActivityChart' => ['Items per month', 'bar', $months->map->items],
        'monthlyCoinsChart' => ['GSCoins per month', 'bar', $months->map->coins],
        'gameChart' => ['Items by game', 'bar', $games],
        'priceChart' => ['Items by price range in GSCoins', 'bar', $prices],
        'timelineChart' => ['Running total of items', 'line', $months->map->running],
    ];
@endphp

@if ($bought['total'] + $sold['total'] === 0)
    <div class="empty-state">
        <h2>No statistics available</h2>
        <p>You don't have any completed transactions yet. Complete some {{ $type === 'auction' ? 'auctions' : 'market transactions' }} to see your statistics here.</p>
        <a href="{{ route("user.{$type}-history") }}" class="btn primary">View history</a>
    </div>
@else
    <div class="listing-header">
        <p class="muted">Completed trades only.</p>
        <a href="{{ route("user.{$type}-history") }}" class="btn">View history</a>
    </div>

    <div class="totals">
        <div>
            <span class="muted">Purchased items</span>
            <strong class="stat-value">{{ number_format($bought['total']) }}</strong>
            <p><x-coin /> {{ number_format($bought['total_spent']) }} GSCoins spent</p>
            <p><x-coin :amount="$bought['avg_price']" /> on average</p>
        </div>
        <div>
            <span class="muted">Sold items</span>
            <strong class="stat-value">{{ number_format($sold['total']) }}</strong>
            <p><x-coin /> {{ number_format($sold['total_earned']) }} GSCoins earned</p>
            <p><x-coin :amount="$sold['avg_price']" /> on average</p>
        </div>
        <div>
            <span class="muted">Net {{ $net >= 0 ? 'profit' : 'loss' }}</span>
            <strong class="stat-value"><x-coin :amount="abs($net)" /></strong>
            <p>over {{ number_format($bought['total'] + $sold['total']) }} transactions</p>
        </div>
        <div>
            <span class="muted">Return</span>
            <strong class="stat-value">{{ $bought['total_spent'] ? number_format($sold['total_earned'] / $bought['total_spent'] * 100, 1) . '%' : 'N/A' }}</strong>
            <p>earned compared to spent</p>
        </div>
    </div>

    <div class="chart-grid">
        @foreach ($charts as $id => [$title, , $rows])
            <section @class(['panel', 'wide' => $loop->last])>
                <h2>{{ $title }}</h2>
                @if ($rows->isEmpty())
                    <p class="muted">No data available.</p>
                @else
                    <div class="chart">
                        <canvas id="{{ $id }}" role="img" aria-label="Chart: {{ strtolower($title) }}, purchased and sold. The breakdown below has the numbers."></canvas>
                    </div>
                @endif
            </section>
        @endforeach
    </div>

    <h2>Breakdown</h2>
    <div class="chart-grid">
        <section class="panel wide">
            <h3>Monthly performance</h3>
            <table class="data-table stacked">
                <thead>
                    <tr>
                        @foreach (['Month', 'Purchased', 'Sold', 'Spent', 'Earned', 'Purchased so far', 'Sold so far'] as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($months->reverse() as $month => $data)
                        <tr>
                            <td data-label="Month"><strong>{{ $month }}</strong></td>
                            <td data-label="Purchased">{{ number_format($data['items'][0]) }}</td>
                            <td data-label="Sold">{{ number_format($data['items'][1]) }}</td>
                            <td data-label="Spent"><x-coin :amount="$data['coins'][0]" /></td>
                            <td data-label="Earned"><x-coin :amount="$data['coins'][1]" /></td>
                            <td data-label="Purchased so far">{{ number_format($data['running'][0]) }}</td>
                            <td data-label="Sold so far">{{ number_format($data['running'][1]) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        @foreach (['Game' => $games, 'Price range' => $prices] as $group => $rows)
            <section class="panel">
                <h3>By {{ strtolower($group) }}</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ $group }} @if ($rows === $prices)<x-coin /> <span class="visually-hidden">in GSCoins</span>@endif</th>
                            <th scope="col">Purchased</th>
                            <th scope="col">Sold</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $label => [$purchasedCount, $soldCount])
                            <tr>
                                <td>{{ $label }}</td>
                                <td>{{ number_format($purchasedCount) }}</td>
                                <td>{{ number_format($soldCount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">No data available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>
    <script>
        Chart.defaults.font = { family: "Archivo, 'Segoe UI', sans-serif", size: 14 };
        Chart.defaults.color = '#b9acbb';
        Chart.defaults.borderColor = '#3b3042';
        Chart.defaults.maintainAspectRatio = false;
        Chart.defaults.animation = false;

        @foreach ($charts as $id => [, $kind, $rows])
            @continue($rows->isEmpty())
            drawChart(@json($id), @json($kind), @json($rows->keys()), @json($rows->pluck(0)), @json($rows->pluck(1)));
        @endforeach

        function drawChart(id, type, labels, purchased, sold) {
            new Chart(document.getElementById(id), {
                type,
                data: {
                    labels,
                    // Told apart by shape too, not only by color
                    datasets: [
                        { label: 'Purchased', data: purchased, backgroundColor: '#6ea8ff', borderColor: '#6ea8ff', pointStyle: 'circle' },
                        { label: 'Sold', data: sold, backgroundColor: '#f0476a', borderColor: '#f0476a', pointStyle: 'rect', borderDash: type === 'line' ? [6, 4] : [] }
                    ].map(dataset => ({ ...dataset, borderWidth: type === 'line' ? 2 : 0, pointRadius: 4, borderRadius: 4, maxBarThickness: 40 }))
                },
                options: {
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    },
                    plugins: { legend: { align: 'start', labels: { usePointStyle: true, boxHeight: 8 } } }
                }
            });
        }
    </script>
@endif
