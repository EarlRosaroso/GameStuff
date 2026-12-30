@php
    // The coins were added after the logged-in user was loaded: show the new balance in the header
    auth()->user()->refresh();
@endphp

<x-layout title="Payment successful - GameStuff">
    <div class="stack">
        <h1>Payment successful</h1>
        <div class="balance stack">
            <x-coin class="pile" />
            <p>
                <span class="price big"><x-coin /><strong class="balance-value">{{ number_format($coins) }}</strong></span>
                GSCoins were added to your wallet.
            </p>
            <p>You paid PHP {{ number_format($amount, 2) }} with GCash.</p>
            <div class="button-row">
                <a href="{{ route('user.dashboard') }}" class="btn primary">Go to the market</a>
                <a href="{{ route('topup.page') }}" class="btn">View wallet</a>
            </div>
        </div>
    </div>
</x-layout>
