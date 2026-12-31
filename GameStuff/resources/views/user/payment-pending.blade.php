@php
    $statusUnknown = !empty($statusUnknown);
@endphp

<x-layout :title="($statusUnknown ? 'Payment status unavailable' : 'Payment pending') . ' - GameStuff'">
    <div class="stack">
        <h1>{{ $statusUnknown ? 'Unable to check payment' : 'Payment pending' }}</h1>
        <div class="balance stack calm">
            <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 7v5l3 2M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z"/></svg>
            @if ($statusUnknown)
                <h2>Status unavailable</h2>
                <p>We couldn't check your payment status yet. Your payment may still go through.</p>
                <p>Please don't pay again until you click "Check status" to verify.</p>
            @else
                <h2>Waiting for GCash payment</h2>
                <p>We've received your payment request but haven't received confirmation from GCash yet.</p>
                <p>This usually takes 1-2 minutes. Please check your GCash app to complete the payment.</p>
            @endif
            <div class="button-row">
                <button type="button" class="btn primary" onclick="window.location.reload()">Check status</button>
                <a href="{{ route('user.dashboard') }}" class="btn">Go to the market</a>
            </div>
        </div>
    </div>
</x-layout>
