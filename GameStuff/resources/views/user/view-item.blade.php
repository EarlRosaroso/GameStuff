@php
    $user = auth()->user();
    $dashboardRoute = $user ? route('user.dashboard') : route('guest.dashboard');
    $available = $item && $item->bot_status !== 'delivered';
    $showBuyForm = false;

    if ($available) {
        $seller = $item->user;
        $itemPrice = $item->price ?? 1; // the price MarketBuyController charges
        $userBalance = $user->gs_coins ?? 0;
        $canBuy = $userBalance >= $itemPrice;
        $isTrading = $item->bot_status !== 'holding';
        $isOwnItem = $user?->id === $item->user_id;
        $showBuyForm = $user && !$isOwnItem && $user->steam_id && !$user->trade_disabled;
        $viewSessionId = uniqid('view_', true);
        $averageRating = $seller->ratingsReceived()->avg('rating') ?? 0;
        $ratingCount = $seller->ratingsReceived()->count();
    }
@endphp

<x-layout :title="($item->name ?? 'Item not found') . ' - GameStuff'">
    <x-slot:head>
        <meta name="csrf-token" content="{{ csrf_token() }}">
    </x-slot:head>

    <script>
        const dashboardUrl = @js($dashboardRoute);

        function redirectAfterCountdown(countdownEl) {
            let countdown = 10;
            const interval = setInterval(() => {
                countdown--;
                countdownEl.textContent = countdown;
                if (countdown <= 0) {
                    clearInterval(interval);
                    window.location.href = dashboardUrl;
                }
            }, 1000);
        }
    </script>

    @if (!$item)
        <div class="empty-state">
            <h1>Item Not Found</h1>
            <p>This item is no longer available or doesn't exist.</p>
            <p><a href="{{ $dashboardRoute }}" class="back-link">Back to market</a></p>
        </div>
    @elseif (!$available)
        <div class="empty-state">
            <h1>{{ $item->name }}</h1>
            <p><strong>Item Sold</strong></p>
            <p>This item has been sold and is no longer available.</p>
            <p>Redirecting to the market in <span id="exitCountdown">10</span> seconds...</p>
            <p><a href="{{ $dashboardRoute }}" class="back-link">Back to market</a></p>
        </div>
        <script>
            redirectAfterCountdown(document.getElementById('exitCountdown'));
        </script>
    @else
        <x-item-details :item="$item" :game="$gameName">
            <x-slot:seller>
                <div class="seller">
                    <span class="icon-btn profile-circle" aria-hidden="true">
                        {{ Str::upper(Str::substr($seller->username, 0, 1)) }}
                        @if ($seller->profile?->profile_picture)
                            <img src="{{ asset('storage/' . $seller->profile->profile_picture) }}" alt="" onerror="this.remove()">
                        @endif
                    </span>
                    <div>
                        <span class="muted">Seller</span>
                        @auth
                            <a href="{{ route('profile.public', $seller->username) }}">{{ $seller->username }}</a>
                        @else
                            <a href="{{ route('login') }}" onclick="document.getElementById('sellerLoginModal').showModal(); return false">{{ $seller->username }}</a>
                        @endauth
                        <p>
                            <span class="stars" aria-hidden="true">★★★★★<span id="sellerStars" style="width: {{ $averageRating * 20 }}%">★★★★★</span></span>
                            <span id="sellerRating">{{ number_format($averageRating, 1) }}/5 ({{ $ratingCount }} {{ Str::plural('rating', $ratingCount) }})</span>
                        </p>
                    </div>
                </div>
                @if ($user && !$isOwnItem)
                    <div role="group" aria-labelledby="rateLabel">
                        <p id="rateLabel">Rate this seller:</p>
                        <div class="button-row">
                            @for ($i = 1; $i <= 5; $i++)
                                <button type="button" class="icon-btn item-rate-star" data-rating="{{ $i }}" aria-label="{{ $i }} {{ Str::plural('star', $i) }}">{{ $i }} ★</button>
                            @endfor
                        </div>
                        <p role="status" id="ratingStatus"></p>
                    </div>
                @endif
            </x-slot:seller>

            <p class="muted" id="viewerCount" hidden></p>

            <div class="stats">
                <div>
                    <span class="muted">Price</span>
                    <strong class="stat-value">{{ number_format($itemPrice) }}</strong>
                    GSCoins
                </div>
            </div>

            @if (!$user)
                <div class="panel">
                    <h2>Sign in to purchase</h2>
                    <p>You need to be logged in to make purchases on GameStuff.</p>
                    <a href="{{ route('login') }}" class="btn primary">Sign in</a>
                    <a href="{{ route('register') }}" class="btn">Create account</a>
                </div>
            @elseif ($isOwnItem)
                <div class="panel">
                    <h2>Your item</h2>
                    <p>You cannot purchase your own listed item.</p>
                </div>
            @elseif (!$user->steam_id)
                <div class="panel">
                    <h2>Connect Steam account</h2>
                    <p>You need to link your GameStuff account to Steam before you can trade or purchase items.</p>
                    <a href="{{ route('steam.login') }}" class="btn primary">Connect Steam</a>
                </div>
            @elseif ($user->trade_disabled)
                <div class="panel">
                    <p>You are trade banned until {{ $user->trade_ban_ends_at?->format('M d, Y H:i') ?? 'an unknown time' }}.</p>
                </div>
            @else
                <form method="POST" action="{{ route('item.buy', $item->id) }}" id="buyForm" class="panel"
                    data-item-id="{{ $item->id }}" data-bot-status="{{ $item->bot_status }}">
                    @csrf
                    <input type="hidden" name="view_session_id" value="{{ $viewSessionId }}">
                    <button type="button" class="btn primary" id="buyButton" @disabled($isTrading || !$canBuy)
                        onclick="document.getElementById('purchaseConfirmationModal').showModal()">
                        {{ $isTrading ? 'Item being traded' : ($canBuy ? 'Purchase now' : 'Not enough coins') }}
                    </button>
                    @if ($isTrading)
                        <p>Someone is currently trading this item. If they complete the purchase, it will no longer be available.</p>
                    @endif
                    @if (!$canBuy)
                        <p>You need <strong>{{ number_format($itemPrice - $userBalance) }} GSCoins</strong> more to purchase this item. Your balance is {{ number_format($userBalance) }} GSCoins.</p>
                        <a href="{{ route('topup.page') }}" class="btn">Add funds</a>
                    @endif
                </form>
            @endif
        </x-item-details>
    @endif

    @if ($available && !$user)
        <x-modal id="sellerLoginModal" title="Sign in required">
            <p>You need to be logged in to view seller profiles and learn more about the community members you're trading with.</p>
            <div class="modal-buttons">
                <a href="{{ route('login') }}" class="modal-btn primary">Sign in</a>
                <a href="{{ route('register') }}" class="modal-btn secondary">Create account</a>
                <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
            </div>
        </x-modal>
    @endif

    @if ($showBuyForm)
        <x-modal id="purchaseConfirmationModal" title="Confirm purchase">
            <p>Are you sure you want to purchase <strong>"{{ $item->name }}"</strong> for <strong>{{ number_format($itemPrice) }} GSCoins</strong>?</p>
            <p>
                Your current balance: {{ number_format($userBalance) }} GSCoins<br>
                Balance after purchase: {{ number_format($userBalance - $itemPrice) }} GSCoins
            </p>
            <div class="modal-buttons">
                <button type="button" class="modal-btn primary" onclick="confirmPurchase()">Yes, purchase now</button>
                <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()" autofocus>Cancel</button>
            </div>
        </x-modal>

        <x-modal id="buySuccessModal" title="Trade initiated">
            <p>Trade successfully initiated. Please check your Steam client to accept the trade. Note that the trade offer will expire in 5 minutes. Do not close this page until declined or confirmed.</p>
            <div class="modal-buttons">
                <button type="button" class="modal-btn primary" onclick="this.closest('dialog').close()">Understood</button>
            </div>
        </x-modal>

        <x-modal id="buyFailedModal" title="Trade failed">
            <p id="buyFailedText"></p>
            <p>Retry in <span id="retryCountdown">30</span> seconds.</p>
            <div class="modal-buttons">
                <button type="button" id="retryBuyButton" class="modal-btn primary" disabled>Retry now</button>
                <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Close</button>
            </div>
        </x-modal>

        <x-modal id="buyDeliveredModal" title="Trade completed!">
            <p>Trade delivered! Redirecting to the market in <span id="deliveredCountdown">10</span> seconds...</p>
            <div class="modal-buttons">
                <a href="{{ $dashboardRoute }}" class="modal-btn primary">Exit now</a>
            </div>
        </x-modal>

        <script>
            const buyForm = document.getElementById('buyForm');
            const buyButton = document.getElementById('buyButton');
            const retryButton = document.getElementById('retryBuyButton');
            const successModal = document.getElementById('buySuccessModal');
            const failedModal = document.getElementById('buyFailedModal');
            let pollingInterval = null;
            let retryInterval = null;

            function confirmPurchase() {
                document.getElementById('purchaseConfirmationModal').close();
                buyForm.dispatchEvent(new Event('submit'));
            }

            function showFailedModal(message) {
                document.getElementById('buyFailedText').textContent = message;
                startRetryCountdown();
                failedModal.showModal();
            }

            function startRetryCountdown() {
                const countdownEl = document.getElementById('retryCountdown');
                let countdown = 30;

                const update = () => {
                    countdownEl.textContent = countdown;
                    retryButton.disabled = buyButton.disabled = countdown > 0;
                    buyButton.textContent = countdown > 0 ? `Purchase (${countdown}s)` : 'Purchase now';
                };
                update();

                clearInterval(retryInterval);
                retryInterval = setInterval(() => {
                    countdown--;
                    update();
                    if (countdown <= 0) clearInterval(retryInterval);
                }, 1000);
            }

            function startPolling(itemId) {
                clearInterval(pollingInterval);
                pollingInterval = setInterval(async () => {
                    try {
                        const res = await fetch(`/api/steam/trade-status/db/${itemId}`);
                        const data = await res.json();
                        if (data.status === 'pending') return;
                        clearInterval(pollingInterval);

                        successModal.close();
                        failedModal.close();
                        if (data.status === 'accepted') showFailedModal('Trade could not be completed.');
                        else if (data.status === 'declined') showFailedModal('Trade was declined.');
                        else if (data.status === 'delivered') {
                            document.getElementById('buyDeliveredModal').showModal();
                            redirectAfterCountdown(document.getElementById('deliveredCountdown'));
                        }
                    } catch (err) {
                        console.error('Polling error:', err);
                    }
                }, 1000);
            }

            buyForm.addEventListener('submit', async e => {
                e.preventDefault();

                if (buyForm.dataset.botStatus !== 'holding') {
                    showFailedModal('This item is currently being traded. Please wait and try again later.');
                    return;
                }

                successModal.showModal();

                try {
                    const response = await fetch(buyForm.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': buyForm.querySelector('input[name="_token"]').value
                        },
                        body: new FormData(buyForm)
                    });
                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        successModal.close();
                        showFailedModal(data.message || 'Trade could not be initiated. The item may currently be unavailable for trade.');
                    } else {
                        startPolling(buyForm.dataset.itemId);
                    }
                } catch (err) {
                    console.error('Buy request error:', err);
                    successModal.close();
                    showFailedModal('Network error. Please try again later.');
                }
            });

            retryButton.addEventListener('click', () => {
                failedModal.close();
                buyForm.dispatchEvent(new Event('submit'));
            });
        </script>
    @endif

    @if ($available && $user)
        <script>
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            // ItemViewController only accepts strings
            const viewSession = JSON.stringify(@js([
                'item_id' => (string) $item->id,
                'view_session_id' => $viewSessionId,
                'user_id' => (string) $user->id,
            ]));

            fetch('/api/item-view/join', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: viewSession
            })
                .then(res => res.ok ? res.json() : Promise.reject(res.status))
                .then(data => {
                    const viewerCount = document.getElementById('viewerCount');
                    viewerCount.textContent = `${data.viewer_count} people viewing this item`;
                    viewerCount.hidden = !(data.viewer_count > 1);
                })
                .catch(err => console.error('Failed to join item view:', err));

            window.addEventListener('beforeunload', () => {
                navigator.sendBeacon('/api/item-view/leave', new Blob([viewSession], { type: 'application/json' }));
            });

            // Seller rating
            const sellerId = @json($seller->id);

            function loadRating() {
                fetch(`/user/${sellerId}/average-rating`)
                    .then(res => res.json())
                    .then(({ average_rating: average, total_ratings: total }) => {
                        document.getElementById('sellerStars').style.width = `${average * 20}%`;
                        document.getElementById('sellerRating').textContent =
                            `${average.toFixed(1)}/5 (${total} rating${total !== 1 ? 's' : ''})`;
                    })
                    .catch(err => console.error('Failed to load the rating:', err));
            }
            loadRating();

            const starButtons = document.querySelectorAll('.item-rate-star');
            starButtons.forEach(button => button.addEventListener('click', () => {
                const status = document.getElementById('ratingStatus');
                starButtons.forEach(btn => btn.disabled = true);

                fetch('{{ route('user.rate') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ rating: button.dataset.rating, seller_id: sellerId })
                })
                    .then(res => res.json())
                    .then(data => {
                        status.textContent = data.message || 'Error submitting rating.';
                        if (data.success) loadRating();
                    })
                    .catch(err => {
                        console.error(err);
                        status.textContent = 'Error submitting rating.';
                    })
                    .finally(() => starButtons.forEach(btn => btn.disabled = false));
            }));
        </script>
    @endif
</x-layout>
