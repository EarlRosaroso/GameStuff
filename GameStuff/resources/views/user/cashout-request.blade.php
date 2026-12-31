<x-layout title="Cash out - GameStuff">
    <div class="listing-header">
        <h1>Cash out</h1>
        <a href="{{ route('cashout.history') }}" class="btn">Cash-out history</a>
    </div>

    @if (session('success'))
        <p class="notice" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error') || $errors->any())
        <div class="notice error" role="alert">
            @foreach (array_filter([session('error'), ...$errors->all()]) as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif
    @if ($hasPending)
        <div class="notice">
            <strong>You have a pending cash-out request</strong>
            <p>Please wait until it is processed before you send another one.</p>
        </div>
    @endif

    <div class="wallet-grid">
        <section class="balance stack" aria-label="Your balance">
            <x-coin class="pile" />
            <div>
                Ready to cash out
                <x-coin :amount="auth()->user()->gs_coins ?? 0" class="price big" />
            </div>
            <p>1 GSCoin is 1 peso, sent to your GCash account. A cash-out usually takes up to 48 hours.</p>
        </section>

        <form class="panel" action="{{ route('cashout.store') }}" method="POST" onsubmit="this.querySelector('[type=submit]').disabled = true">
            @csrf
            <div>
                <label class="filter-label" for="gcash_number">GCash number</label>
                <input type="tel" class="filter-input" id="gcash_number" name="gcash_number" value="{{ old('gcash_number') }}"
                    placeholder="09XXXXXXXXX or +639XXXXXXXXX" pattern="(09|\+639)\d{9}" title="Enter a valid GCash number (09XXXXXXXXX or +639XXXXXXXXX)"
                    required aria-describedby="gcashHint" @disabled($hasPending)>
                <p class="muted" id="gcashHint">We send the money to this number. Never share your OTP or password.</p>
            </div>
            <div>
                <label class="filter-label" for="amount">Amount</label>
                <select class="filter-select" id="amount" name="amount" required @disabled($hasPending)>
                    <option value="">Select an amount</option>
                    @foreach ([100, 200, 500, 1000] as $amount)
                        <option value="{{ $amount }}" @selected(old('amount') == $amount)>PHP {{ number_format($amount) }}</option>
                    @endforeach
                </select>
            </div>
            <label class="check">
                <input type="checkbox" name="agree_terms" required @disabled($hasPending)>
                I confirm this is my GCash account and I will not share my password or OTP.
            </label>
            <button type="submit" class="btn primary" autocomplete="off" @disabled($hasPending)>Request cash-out</button>
        </form>
    </div>
</x-layout>
