<x-layout title="Wallet - GameStuff">
    <h1>Wallet</h1>

    @if (session('error'))
        <p class="notice error" role="alert">{{ session('error') }}</p>
    @endif

    <section class="balance stats" aria-label="Your balance">
        <x-coin class="pile" />
        <div>
            Ready to spend
            <span class="price big"><x-coin /><strong class="balance-value">{{ number_format(auth()->user()->gs_coins ?? 0) }}</strong> <span class="visually-hidden">GSCoins</span></span>
        </div>
        <div>
            On hold
            <span class="price"><x-coin /><strong class="stat-value">{{ number_format(auth()->user()->locked_gscoins ?? 0) }}</strong> <span class="visually-hidden">GSCoins</span></span>
        </div>
        <a href="{{ route('cashout.create') }}" class="btn">Cash out to GCash</a>
    </section>

    <div class="wallet-grid">
        <form id="topupForm" class="panel" method="POST" action="{{ route('topup.create-payment') }}">
            @csrf
            <div>
                <h2 id="topupTitle">Top up</h2>
                <p class="muted">1 peso is 1 GSCoin. Coins arrive once GCash confirms the payment.</p>
            </div>
            <div class="packs" role="radiogroup" aria-labelledby="topupTitle">
                @foreach ([100, 200, 500, 1000, 2000] as $pack)
                    <label class="pack">
                        <input type="radio" name="amount" value="{{ $pack }}" @checked($pack === 500)>
                        <x-coin :amount="$pack" class="price" />
                        PHP {{ number_format($pack) }}
                    </label>
                @endforeach
            </div>
            <label class="check">
                <input type="checkbox" name="agree" required>
                <span>I agree to the <a href="{{ route('terms') }}" target="_blank">Terms of Service</a> and understand that my GSCoins are added after GCash confirms the payment.</span>
            </label>
            <p class="form-errors" id="payError" role="alert"></p>
            <button type="submit" class="btn primary" id="payButton" disabled>Pay PHP 500 with GCash</button>
        </form>

        <section class="panel" aria-labelledby="activityTitle">
            <h2 id="activityTitle">Recent activity</h2>
            @if ($activity->isEmpty())
                <div class="empty-state">
                    <x-coin />
                    <h3>No activity yet.</h3>
                    <p>Your top-ups, cash-outs and trades will show here.</p>
                </div>
            @else
                <ul class="activity">
                    @foreach ($activity as $entry)
                        <li>
                            <div>
                                <strong>{{ $entry['title'] }}</strong>
                                <p class="muted">{{ $entry['detail'] }}, {{ $entry['date']?->format('M j, Y') ?? 'unknown date' }}</p>
                            </div>
                            <span @class(['amount', 'gained' => $entry['sign'] === '+', 'pending' => $entry['pending']])>{{ $entry['sign'] . number_format($entry['coins']) }}<x-coin /> <span class="visually-hidden">GSCoins</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <script>
        const form = document.getElementById('topupForm');
        const payButton = document.getElementById('payButton');
        const payError = document.getElementById('payError');
        let sending = false;

        function updateButton() {
            payButton.disabled = sending || !form.elements.agree.checked;
            payButton.textContent = sending
                ? 'Opening GCash...'
                : `Pay PHP ${Number(form.elements.amount.value).toLocaleString('en-US')} with GCash`;
        }

        // Returns what went wrong, or nothing when the browser is on its way to GCash
        async function pay() {
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': form.elements._token.value,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ amount: Number(form.elements.amount.value), payment_method: 'gcash' })
                });
                if (response.status === 419) return 'Your session has expired. Reload the page and try again.';

                const data = await response.json().catch(() => null);
                if (!response.ok || !data?.success || !data.redirect_url) {
                    return data?.message || 'The payment could not be started. Please try again.';
                }
                window.location.href = data.redirect_url;
            } catch (error) {
                console.error('Payment request error:', error);
                return 'Network error. Please try again.';
            }
        }

        form.addEventListener('change', updateButton);
        form.addEventListener('submit', async e => {
            e.preventDefault();
            if (sending) return;
            sending = true;
            payError.textContent = '';
            updateButton();

            const problem = await pay();
            if (!problem) return;
            sending = false;
            payError.textContent = problem;
            updateButton();
        });

        // The browser can bring back the page, or only the form's values, with the Back button
        window.addEventListener('pageshow', e => {
            if (e.persisted) sending = false;
            updateButton();
        });
    </script>
</x-layout>
