@props(['amount' => null])
@isset($amount)
<span {{ $attributes->class('coins') }}><x-coin />{{ number_format($amount) }} <span class="visually-hidden">GSCoins</span></span>
@else
<svg {{ $attributes->class('coin') }} aria-hidden="true" viewBox="0 0 32 32">
    <circle cx="16" cy="17" r="14.5" fill="#a86c0b"/>
    <circle cx="16" cy="15" r="14.5" fill="#ffc145"/>
    <circle cx="16" cy="15" r="11" fill="#dd9a1c"/>
    <path d="M20.8 12 16 9.2 11 12.1v5.8l5 2.9 5-2.9v-2.7h-4.4" fill="none" stroke="#fff6dc" stroke-width="2.7"/>
</svg>
@endisset
