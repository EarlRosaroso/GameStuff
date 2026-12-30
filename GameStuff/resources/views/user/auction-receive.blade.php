@php
    $won = $item->listing_status == 0 && $item->highest_bidder_id === auth()->id();
    $delivered = $item->bot_status === 'delivered';
@endphp

<x-layout :title="($won ? 'Auction Won: ' : 'Auction: ') . $item->name . ' - GameStuff'">
    <x-item-details :item="$item" :game="$gameName">
        @if ($won)
            <p class="notice">Congratulations! You won this auction.</p>
            <div class="deal">
                <div>
                    Final winning bid
                    <strong class="price"><x-coin />{{ number_format($item->current_bid ?? 0) }} <span class="visually-hidden">GSCoins</span></strong>
                </div>
            </div>

            <div class="stack">
                @if ($delivered)
                    <h2>Item already received</h2>
                    <p>Your item has been successfully delivered to your inventory.</p>
                @else
                    <h2>Next steps</h2>
                    <p>Click "Receive item" to start the trade. Make sure your Steam trade URL is set and you're logged into Steam.</p>
                    <form method="POST" action="{{ route('auction.receive', $item->id) }}" id="auction-won-receiveForm" class="stack" data-item-id="{{ $item->id }}">
                        @csrf
                        <button type="submit" class="btn primary" id="auction-won-receiveButton" autocomplete="off">Receive item</button>
                    </form>
                @endif
            </div>
        @else
            <div class="stack">
                <p>This page is where the winner of the auction claims the item. See the auction page for its bids and result.</p>
                <a href="{{ route('auction.show', $item->id) }}" class="btn primary">View auction</a>
            </div>
        @endif

        <x-slot:facts>
            @if ($won)
                <div>
                    <dt>Your status</dt>
                    <dd>Winner</dd>
                </div>
                <div>
                    <dt>Auction ended</dt>
                    <dd>{{ $item->updated_at->format('M d, Y H:i') }}</dd>
                </div>
                <div>
                    <dt>Bot status</dt>
                    <dd>{{ ucfirst($item->bot_status) }}</dd>
                </div>
            @else
                <div>
                    <dt>Starting bid</dt>
                    <dd><strong class="price"><x-coin />{{ number_format($item->starting_bid) }} <span class="visually-hidden">GSCoins</span></strong></dd>
                </div>
            @endif
        </x-slot:facts>
    </x-item-details>

    @if ($won && !$delivered)
        <x-modal id="auction-won-receiveSuccessModal" title="Success!">
            <p id="auction-won-receiveSuccessMessage"></p>
            <div class="modal-buttons">
                <button type="button" class="modal-btn primary" onclick="this.closest('dialog').close()">Continue</button>
            </div>
        </x-modal>

        <x-modal id="auction-won-receiveFailedModal" title="Reception failed">
            <p>
                <span id="auction-won-receiveFailedText"></span>
                Retry in <span id="auction-won-retryCountdown">30</span> seconds.
            </p>
            <div class="modal-buttons">
                <button type="button" id="auction-won-retryReceiveButton" class="modal-btn primary" disabled>Retry now</button>
                <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Close</button>
            </div>
        </x-modal>

        <script>
            const receiveForm = document.getElementById('auction-won-receiveForm');
            const receiveButton = document.getElementById('auction-won-receiveButton');
            const successModal = document.getElementById('auction-won-receiveSuccessModal');
            const failedModal = document.getElementById('auction-won-receiveFailedModal');
            const retryButton = document.getElementById('auction-won-retryReceiveButton');
            let pollingInterval = null;
            let retryInterval = null;

            function showSuccess(message) {
                document.getElementById('auction-won-receiveSuccessMessage').textContent = message;
                successModal.showModal();
            }

            function showFailed(message) {
                document.getElementById('auction-won-receiveFailedText').textContent = message;
                receiveButton.disabled = false;
                startRetryCountdown();
                failedModal.showModal();
            }

            function startRetryCountdown() {
                const countdownEl = document.getElementById('auction-won-retryCountdown');
                let countdown = 30;
                retryButton.disabled = true;
                countdownEl.textContent = countdown;

                clearInterval(retryInterval);
                retryInterval = setInterval(() => {
                    countdown--;
                    countdownEl.textContent = countdown;
                    if (countdown <= 0) {
                        clearInterval(retryInterval);
                        retryButton.disabled = false;
                    }
                }, 1000);
            }

            function startPolling(itemId) {
                clearInterval(pollingInterval);
                pollingInterval = setInterval(async () => {
                    try {
                        const res = await fetch(`/api/auction-bot/trade-status/db/${itemId}`);
                        const data = await res.json();
                        if (data.status === 'pending') return;
                        clearInterval(pollingInterval);

                        successModal.close();
                        failedModal.close();
                        if (data.status === 'accepted') showFailed('Trade could not be completed.');
                        else if (data.status === 'delivered') showSuccess('Trade delivered successfully!');
                        else if (data.status === 'declined') showFailed('Trade was declined.');
                    } catch (err) {
                        console.error('Polling error:', err);
                    }
                }, 1000);
            }

            receiveForm.addEventListener('submit', async e => {
                e.preventDefault();
                if (receiveButton.disabled) return;
                receiveButton.disabled = true; // until it fails: a second claim would be refused while the trade is pending
                const itemId = receiveForm.dataset.itemId;
                const csrfToken = receiveForm.querySelector('input[name="_token"]').value;

                try {
                    const res = await fetch(receiveForm.action, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                        body: JSON.stringify({ _token: csrfToken, id: itemId })
                    });
                    const data = await res.json();

                    if (!res.ok || !data.success) {
                        showFailed('Reception failed.');
                    } else {
                        showSuccess('Successfully initiated the trade. Please check your Steam client to proceed.');
                        startPolling(itemId);
                    }
                } catch (err) {
                    console.error('Receive request error:', err);
                    showFailed('Bot unreachable. Try again later.');
                }
            });

            retryButton.addEventListener('click', () => {
                failedModal.close();
                receiveForm.dispatchEvent(new Event('submit'));
            });
        </script>
    @endif
</x-layout>
