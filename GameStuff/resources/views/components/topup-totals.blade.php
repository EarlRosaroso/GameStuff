{{-- $groups: the number of top-ups, their amount and coins, by completed, pending and failed --}}
@props(['groups'])

@php
    $completed = $groups->get('completed');
    $count = fn ($state) => number_format($groups->get($state)->count ?? 0);
@endphp

<div class="totals">
    <div>
        <span class="muted">All top-ups</span>
        <strong class="stat-value">{{ number_format($groups->sum('count')) }}</strong>
        {{ $count('completed') }} completed, {{ $count('pending') }} pending, {{ $count('failed') }} failed
    </div>
    <div>
        <span class="muted">Amount paid</span>
        <strong class="stat-value">PHP {{ number_format($completed->amount ?? 0, 2) }}</strong>
        Average top-up: PHP&nbsp;{{ number_format($completed ? $completed->amount / $completed->count : 0, 2) }}
    </div>
    <div>
        <span class="muted">GSCoins received</span>
        <strong class="stat-value"><x-coin :amount="$completed->coins ?? 0" /></strong>
    </div>
</div>
