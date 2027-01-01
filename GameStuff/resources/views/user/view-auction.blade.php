@php
    $user = auth()->user();
    $ended = $item->has_ended;
    $currentBid = (int) ($item->current_bid ?? $item->starting_bid);
    $buyoutPrice = $item->effective_buyout_price;
@endphp

<x-layout :title="'Auction: ' . $item->name . ' - GameStuff'">
    <x-slot:head>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="auth-id" content="{{ auth()->id() }}">
        <meta name="auction-id" content="{{ $item->id }}">
        <script src="https://cdn.socket.io/4.7.2/socket.io.min.js"></script>
        <x-chat-socket />
    </x-slot:head>

    <x-item-details :item="$item" :game="$gameName">
        <div class="deal">
            <div>
                {{ !$ended ? 'Current bid' : ($item->winner ? 'Winning bid' : 'Starting bid') }}
                <strong class="price"><x-coin /><span id="auction-current-bid">{{ number_format($currentBid) }}</span> <span class="visually-hidden">GSCoins</span></strong>
            </div>
            <div class="deal-time">
                @if ($ended)
                    Status <strong class="feature-time">Ended</strong>
                @else
                    Ends in <strong class="feature-time"><x-time-left :end="$item->end_time" /></strong>
                    <span class="muted">{{ $item->end_time->format('F j, Y, g:i a') }}</span>
                @endif
            </div>
        </div>

        @if ($ended)
            <div class="stack">
                <h2>Auction ended</h2>
                @if ($item->winner)
                    <p>Congratulations to <strong>{{ $item->winner->username }}</strong> who won this item with a bid of {{ number_format($currentBid) }} GSCoins!</p>
                @else
                    <p>{{ $item->takedown_reason === null ? 'No bids were placed.' : 'This auction was taken down by an admin.' }}</p>
                @endif
                <p class="muted">No further bids can be placed.</p>
            </div>
        @elseif (!$user)
            <div class="stack">
                <p>Please sign in to place a bid.</p>
                <a href="{{ route('login') }}" class="btn primary">Sign in</a>
                <a href="{{ route('register') }}" class="btn">Create account</a>
            </div>
        @elseif (!$user->steam_id)
            <div class="stack">
                <p>You need to link your GameStuff account to Steam before bidding.</p>
                <a href="{{ route('steam.login') }}" class="btn primary">Connect Steam</a>
            </div>
        @elseif ($user->trade_disabled)
            <div class="stack">
                <p>You are trade banned until {{ $user->trade_ban_ends_at?->format('M d, Y H:i') ?? 'an unknown time' }}.</p>
            </div>
        @elseif ($user->id === $item->user_id)
            <div class="stack">
                <p>You cannot bid on your own auction.</p>
            </div>
        @else
            <form id="auction-bidForm" class="stack" method="POST" action="{{ route('auction.place-bid', $item->id) }}">
                @csrf
                <label for="auction-bidAmount"><strong>Your bid in GSCoins</strong></label>
                <div class="button-row">
                    <input id="auction-bidAmount" class="filter-input" name="amount" type="number" inputmode="numeric"
                        min="{{ $currentBid + 1 }}" required aria-describedby="auction-bidHint">
                    @foreach ([50, 100, 250] as $step)
                        <button type="button" class="btn" data-step="{{ $step }}">+{{ $step }}</button>
                    @endforeach
                </div>
                <p class="muted" id="auction-bidHint">Minimum bid: <span id="auction-minBid">{{ number_format($currentBid + 1) }}</span> GSCoins</p>
                @if ($buyoutPrice)
                    <p class="muted">A bid of {{ number_format($buyoutPrice) }} GSCoins or more buys the item at once for {{ number_format($buyoutPrice) }} GSCoins.</p>
                @endif
                <p class="muted">Placing a bid will lock the entered amount of your GSCoins until you are outbid or win the auction.</p>
                <label class="check">
                    <input type="checkbox" id="auction-ackCheckbox" autocomplete="off">
                    I understand that this amount will be locked and cannot be used for other purchases.
                </label>
                <button type="submit" class="btn primary" id="auction-confirmBidBtn" disabled>Place bid</button>
                <p role="status" id="auction-bidStatus"></p>
            </form>

            @if ($buyoutPrice)
                <x-modal id="auction-buyoutModal" title="Buy this item now?">
                    <p>Your bid reaches the buyout price. You will buy <strong>"{{ $item->name }}"</strong> now for <strong>{{ number_format($buyoutPrice) }} GSCoins</strong>, even if you entered more.</p>
                    <div class="modal-buttons">
                        <button type="submit" form="auction-bidForm" id="auction-buyoutBtn" class="modal-btn primary">Yes, buy now</button>
                        <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()" autofocus>Cancel</button>
                    </div>
                </x-modal>
            @endif
        @endif

        <x-slot:facts>
            <div>
                <dt>Starting bid</dt>
                <dd><strong class="price"><x-coin />{{ number_format($item->starting_bid) }} <span class="visually-hidden">GSCoins</span></strong></dd>
            </div>
            @if ($buyoutPrice)
                <div>
                    <dt>Buyout price</dt>
                    <dd><strong class="price"><x-coin />{{ number_format($buyoutPrice) }} <span class="visually-hidden">GSCoins</span></strong></dd>
                </div>
            @endif
        </x-slot:facts>

        <x-slot:bids>
            <section class="panel">
                <h2>Leaderboard</h2>
                <div id="auction-leaderboard-rows">
                    <p class="muted">{{ $user ? 'Loading leaderboard...' : 'Sign in to see the leaderboard.' }}</p>
                </div>
            </section>
            <section class="panel">
                <h2 id="auction-historyTitle">Bid history</h2>
                <div id="auction-bidHistory" role="log" aria-live="polite" aria-labelledby="auction-historyTitle" tabindex="0">
                    @foreach ($bids->reverse() as $bid)
                        <div @class(['auction-bid-entry', 'your-bid' => $bid->user_id === auth()->id()])>
                            <span class="bid-user">{{ $bid->user->username }}</span>
                            <span class="muted">{{ $bid->created_at->format('M d, H:i') }}</span>
                            <strong class="price"><x-coin />{{ number_format($bid->amount) }} <span class="visually-hidden">GSCoins</span></strong>
                        </div>
                    @endforeach
                </div>
            </section>
        </x-slot:bids>
    </x-item-details>

    @guest
        <script src="{{ asset('js/escape-html.js') }}"></script>
    @endguest
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const user = @js($user?->only('id', 'username'));
            const auctionId = @json($item->id);
            const buyoutPrice = @json($buyoutPrice);
            let currentBid = @json($currentBid);

            const historyBox = document.getElementById('auction-bidHistory');
            const leaderboardRows = document.getElementById('auction-leaderboard-rows');

            const bidForm = document.getElementById('auction-bidForm');
            const amountInput = document.getElementById('auction-bidAmount');
            const ackCheckbox = document.getElementById('auction-ackCheckbox');
            const bidButton = document.getElementById('auction-confirmBidBtn');
            const buyoutModal = document.getElementById('auction-buyoutModal');

            let sending = false;
            let cooldown = 0; // seconds left

            function updateBidButton() {
                bidButton.disabled = sending || cooldown > 0 || !ackCheckbox.checked;
                bidButton.textContent = cooldown > 0 ? `Cooldown: ${cooldown}s` : 'Place bid';
            }

            function startCooldown() {
                cooldown = 5;
                const timer = setInterval(() => {
                    cooldown--;
                    if (cooldown <= 0) clearInterval(timer);
                    updateBidButton();
                }, 1000);
            }

            function showStatus(message) {
                document.getElementById('auction-bidStatus').textContent = message;
            }

            // Answers can arrive out of order, and a bid only ever goes up
            function setCurrentBid(bid) {
                if (!(Number(bid) > currentBid)) return;

                currentBid = Number(bid);
                document.getElementById('auction-current-bid').textContent = currentBid.toLocaleString();
                if (bidForm) {
                    amountInput.min = currentBid + 1;
                    document.getElementById('auction-minBid').textContent = (currentBid + 1).toLocaleString();
                }
            }

            function formatTime(iso) {
                return iso ? new Date(iso).toLocaleString(undefined, {month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit'}) : 'just now';
            }

            function appendSystem(msg) {
                const div = document.createElement('div');
                div.className = 'muted';
                div.innerHTML = escapeHtml(msg);
                historyBox.prepend(div);
            }

            function appendBidEntry({username, bid, time, isYou = false}) {
                if (!username) return;

                const wrapper = document.createElement('div');
                wrapper.className = `auction-bid-entry ${isYou ? 'your-bid' : ''}`;

                const bidDisplay = (bid != null && !isNaN(bid)) ? parseFloat(bid).toLocaleString() : '';

                wrapper.innerHTML = `
                    <span class="bid-user">${escapeHtml(username)}</span>
                    <span class="muted">${formatTime(time)}</span>
                    <strong class="price"><x-coin />${bidDisplay} <span class="visually-hidden">GSCoins</span></strong>
                `;

                historyBox.prepend(wrapper);
                const entries = historyBox.querySelectorAll('.auction-bid-entry');
                if (entries.length > 20) entries[entries.length - 1].remove();
            }

            function renderLeaderboard(list) {
                leaderboardRows.innerHTML = '';

                if (!list.length) {
                    leaderboardRows.innerHTML = '<p class="muted">No bids yet.</p>';
                    return;
                }

                list.forEach((row, i) => {
                    const div = document.createElement('div');
                    div.className = 'auction-leaderboard-row';

                    const bidValue = parseFloat(row.bid).toLocaleString();
                    const rankIcon = `#${i + 1}`;

                    div.innerHTML = `
                        <span class="muted">${rankIcon}</span>
                        <span>${escapeHtml(row.username)}</span>
                        <strong class="price"><x-coin />${bidValue} <span class="visually-hidden">GSCoins</span></strong>
                    `;

                    leaderboardRows.appendChild(div);
                });
            }

            function loadLeaderboard() {
                if (!user) return; // the server only answers signed-in users

                fetch(`/auctions/${auctionId}/leaderboard`)
                    .then(r => r.ok ? r.json() : Promise.reject())
                    .then(renderLeaderboard)
                    .catch(() => leaderboardRows.innerHTML = '<p class="muted">The leaderboard could not be loaded.</p>');
            }

            ackCheckbox?.addEventListener('change', updateBidButton);

            bidForm?.querySelectorAll('[data-step]').forEach(button => button.addEventListener('click', () => {
                amountInput.value = Math.max(Number(amountInput.value), currentBid) + Number(button.dataset.step);
            }));

            bidForm?.addEventListener('submit', async e => {
                e.preventDefault();
                if (sending || !ackCheckbox.checked) return;
                if (cooldown > 0) return showStatus('Please wait for the cooldown to finish before placing another bid.');

                let amount = parseFloat(amountInput.value);
                if (!amount || amount <= 0) return showStatus('Enter a valid amount');

                if (buyoutPrice && amount >= buyoutPrice) {
                    if (e.submitter?.id !== 'auction-buyoutBtn') return buyoutModal.showModal();
                    buyoutModal.close();
                    amount = buyoutPrice; // never more than the dialog said, even if the auction changed since
                }

                sending = true;
                updateBidButton();
                showStatus('Placing your bid...');

                try {
                    const res = await fetch(bidForm.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({amount})
                    });

                    if (res.status === 419) return showStatus('Your session has expired. Please refresh the page and try again.');

                    let data;
                    const responseText = await res.text();
                    try {
                        data = JSON.parse(responseText);
                    } catch {
                        return showStatus('The server returned an error page. Please refresh the page and try again.');
                    }

                    if (!res.ok || !data.success) return showStatus(data.message || 'Failed to place bid');

                    setCurrentBid(data.amount);
                    startCooldown();
                    bidForm.reset();
                    showStatus(`${data.closed ? 'Item bought' : 'Bid placed'}. ${parseFloat(data.amount).toLocaleString()} GSCoins are now locked.`);
                } catch (err) {
                    console.error('Bid request error:', err);
                    showStatus('Network error. Please try again.');
                } finally {
                    sending = false;
                    updateBidButton();
                }
            });

            loadLeaderboard(); // not only on connect: the chat server may be down

            const socket = connectChat();

            socket.on('connect', () => {
                socket.emit('auction:join', { auctionId });
                loadLeaderboard();
            });

            socket.on('auction:userJoined', ({username}) =>
                appendSystem(`${username} has entered the auction room`));

            socket.on('auction:userLeft', ({username}) =>
                appendSystem(`${username} has left the auction room`));

            socket.on('auction:bidUpdated', ({ newBid, bidderName, time }) => {
                setCurrentBid(newBid);
                appendBidEntry({ username: bidderName, bid: newBid, time, isYou: user?.username === bidderName });
                loadLeaderboard();
            });

            socket.on('auction_finished', () => window.location.reload());
        });
    </script>
</x-layout>
