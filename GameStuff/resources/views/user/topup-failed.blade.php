<x-layout title="Payment failed - GameStuff">
    <h1>Payment failed</h1>

    <p class="notice error" role="alert">{{ session('error') ?? 'Your payment was not completed.' }}</p>

    <div class="balance stack calm">
        <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 3 2.500 20h19L12 3Zm0 7v4.500m0 2.500v.1"/></svg>
        <h2>Before you try again</h2>
        <p>Check your GCash app first. If the money was taken, do not pay again: <a href="{{ route('reports.create.general') }}">report the problem</a> to us.</p>
        <p>Common causes are a low GCash balance, wrong payment details, a lost connection or a problem at GCash.</p>
        <div class="button-row">
            <a href="{{ route('topup.page') }}" class="btn primary">Try again</a>
            <a href="{{ route('user.dashboard') }}" class="btn">Go to the market</a>
        </div>
    </div>
</x-layout>
