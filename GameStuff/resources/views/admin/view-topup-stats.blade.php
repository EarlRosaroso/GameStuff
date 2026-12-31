@php
    $charts = [
        'daysChart' => ['Completed top-ups in the last 30 days, in PHP', 'line', $days, 'Day', 'Amount'],
        'methodsChart' => ['All top-ups by payment method', 'bar', $methods, 'Payment method', 'Top-ups'],
        'statusChart' => ['All top-ups by status', 'bar', $statuses, 'Status', 'Top-ups'],
    ];
@endphp

<x-layout title="Top-up statistics - GameStuff">
    <div class="listing-header">
        <h1>Top-up statistics</h1>
        <a href="{{ route('admin.view.topup.reports') }}" class="btn">View top-up reports</a>
    </div>

    <x-topup-totals :groups="$groups" />
    <p class="muted">The amounts, average, GSCoins and 30-day chart count completed top-ups only. The other charts count every top-up.</p>

    <div class="chart-grid">
        @foreach ($charts as $id => [$title, , $rows, $label, $value])
            <section @class(['panel', 'wide' => $loop->first])>
                <h2>{{ $title }}</h2>
                @if ($rows->isEmpty())
                    <p class="muted">No data available.</p>
                @else
                    <div class="chart">
                        <canvas id="{{ $id }}" role="img" aria-label="Chart: {{ $title }}. The table below has the numbers."></canvas>
                    </div>
                    <details @if (!$loop->first) open @endif>
                        <summary>Show the numbers</summary>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">{{ $label }}</th>
                                    <th scope="col">{{ $value }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $name => $number)
                                    <tr>
                                        <td><strong>{{ $name }}</strong></td>
                                        <td>{{ $value === 'Amount' ? 'PHP ' . number_format($number, 2) : number_format($number) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                @endif
            </section>
        @endforeach
    </div>

    <x-chart-setup />
    <script>
        @foreach ($charts as $id => [, $kind, $rows, , $value])
            @continue($rows->isEmpty())
            drawChart(@json($id), @json($kind), @json($value), @json($rows->keys()), @json($rows->values()));
        @endforeach

        function drawChart(id, type, label, labels, data) {
            new Chart(document.getElementById(id), {
                type,
                data: {
                    labels,
                    datasets: [{ label, data, backgroundColor: '#6ea8ff', borderColor: '#6ea8ff', borderWidth: type === 'line' ? 2 : 0, pointRadius: 4, borderRadius: 4, maxBarThickness: 40 }]
                },
                options: {
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }
    </script>
</x-layout>
