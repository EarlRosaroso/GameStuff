<x-layout title="Help - GameStuff">
    <div class="prose stack">
        <h1>Help</h1>

        <h2>GSCoins</h2>
        <p>You buy and sell on GameStuff with GSCoins. 1 GSCoin is 1 peso.</p>
        <p>Your wallet shows the coins you can spend and the coins on hold. Coins are on hold while you have the highest bid in an auction, while a purchase waits for its trade, and while a cash-out is pending. The seller gets the coins when the buyer accepts the Steam trade offer.</p>

        <h2>Top-ups</h2>
        <p>Open your wallet, choose PHP 100, 200, 500, 1,000 or 2,000, and pay with GCash. The payment goes through PayMongo. Your GSCoins are added once the payment is confirmed.</p>

        <h2>Cash-outs</h2>
        <p>You can cash out PHP 100, 200, 500 or 1,000 to a GCash number. You can have one pending request at a time.</p>
        <p>The coins stay on hold until an admin approves or rejects the request, which usually takes up to 48 hours. If it is rejected, they go back to your balance and you see the reason in your cash-out history.</p>

        <h2>Steam trade offers</h2>
        <p>You can trade Counter-Strike 2 and Dota 2 items. To list, buy or bid, first link your Steam account.</p>
        <p>Items move through our Steam bots. When you list an item, a bot sends you a trade offer that asks for it. When you buy, win or take back an item, a bot sends you an offer that gives it to you. Check in Steam that the offer holds the right item before you accept.</p>
        <p>An offer is cancelled after 5 minutes. If you decline it or it is cancelled:</p>
        <ul>
            <li>a new listing is not made</li>
            <li>a market purchase is undone and your coins are released</li>
            <li>an item you won stays yours to claim, and your coins stay on hold</li>
            <li>an item you wanted back stays with the bot, and you can ask for it again</li>
        </ul>

        <h2>Trade locks</h2>
        <p>After a trade, an item can be locked for a while before it can be traded again. We use the end date that Steam gives, or about 7 days if there is none.</p>
        <p>During the lock, the item is not for sale and you cannot take it back. The pages with your listings show when the lock ends.</p>

        <h2>Auctions</h2>
        <p>When you start an auction, you set the starting bid, the end time and, if you want, a buyout price. The end time must be at least 8 days away, because the item is usually locked first. Bidding opens within about an hour after the lock ends.</p>
        <p>Each bid must be higher than the current one. Your coins are held while your bid is the highest and released when someone outbids you. A bid that reaches the buyout price wins at that price and ends the auction.</p>
        <p>If you win, open the notification and choose "Receive item" to get the trade offer. If nobody bids, the seller can relist the item or take it back. After the first bid, the seller can no longer change the starting bid or take the item back.</p>

        <h2>Something went wrong?</h2>
        <p>Send a <a href="{{ route('reports.create.general') }}">report</a> about a bug, a listing or a purchase. For anything else, see <a href="{{ route('contact') }}">Contact</a>.</p>
    </div>
</x-layout>
