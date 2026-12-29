@php
    $statusUnknown = !empty($statusUnknown);
@endphp

<x-layout :title="($statusUnknown ? 'Payment Status Unavailable' : 'Payment Pending') . ' - GameStuff'">
    <div class="stack">
        <h1>{{ $statusUnknown ? 'Unable to Check Payment' : 'Payment Pending' }}</h1>
        <div class="panel">
            @if ($statusUnknown)
                <h2>Status Unavailable</h2>
                <p>We couldn't check your payment status yet. Your payment may still go through.</p>
                <p>Please don't pay again until you click Check Status to verify.</p>
            @else
                <h2>Waiting for GCash Payment</h2>
                <p>We've received your payment request but haven't received confirmation from GCash yet.</p>
                <p>This usually takes 1-2 minutes. Please check your GCash app to complete the payment.</p>
            @endif
            <div class="button-row">
                <button type="button" class="btn primary" onclick="window.location.reload()">Check Status</button>
                <a href="{{ route('user.dashboard') }}" class="btn">Go to the market</a>
            </div>
        </div>
    </div>
</x-layout>
