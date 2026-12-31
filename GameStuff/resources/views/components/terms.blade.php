@props(['level' => 2])

{{-- The only copy of the terms: the terms page and the sign-up dialog, which needs a lower heading level, both show it --}}
<h{{ $level }}>1. Acceptance of terms</h{{ $level }}>
<p>By creating an account on GameStuff, you agree to comply with and be legally bound by these Terms of Service.</p>

<h{{ $level }}>2. User conduct</h{{ $level }}>
<p>You are responsible for any content you upload, trade, or share on our platform. We expect all users to maintain a respectful and lawful environment.</p>
<ul>
    <li>Do not post offensive, harassing, or discriminatory content</li>
    <li>Do not engage in fraudulent activities or scams</li>
    <li>Respect intellectual property and copyright laws</li>
    <li>Do not attempt to manipulate the marketplace</li>
</ul>

<h{{ $level }}>3. Account security</h{{ $level }}>
<p>You are responsible for maintaining the confidentiality of your login credentials and for all activities that occur under your account.</p>

<h{{ $level }}>4. Virtual items and trading</h{{ $level }}>
<p>GameStuff facilitates the trading of virtual items. We are not responsible for:</p>
<ul>
    <li>Changes to game mechanics that affect item values</li>
    <li>Item duplication or removal by game developers</li>
    <li>Market fluctuations in item prices</li>
</ul>

<h{{ $level }}>5. GSCoins and transactions</h{{ $level }}>
<p>GSCoins are our platform's virtual currency. Completed transactions are final, and refunds are only issued in exceptional circumstances. If a market purchase fails or a cash-out is rejected, the GSCoins held for it go back to your balance.</p>

<h{{ $level }}>6. Privacy and data</h{{ $level }}>
<p>We collect and process data as outlined in our <a href="{{ route('privacy') }}" target="_blank">Privacy Policy</a>. It also names the outside services that receive some of your data, such as PayMongo for payments.</p>

<h{{ $level }}>7. Steam integration</h{{ $level }}>
<p>By linking your Steam account or signing in with it, you authorize us to access your public Steam inventory and profile name, and to send you trade offers for the items you list, buy, win or take back.</p>

<h{{ $level }}>8. Modifications</h{{ $level }}>
<p>We may update these terms periodically. Continued use of GameStuff after changes constitutes acceptance of the new terms.</p>

<h{{ $level }}>9. Termination</h{{ $level }}>
<p>Accounts violating these terms may be muted, banned from trading or permanently removed at our discretion.</p>

<h{{ $level }}>10. Limitation of liability</h{{ $level }}>
<p>GameStuff is provided "as is" without warranties. We are not liable for indirect damages resulting from platform use.</p>

<h{{ $level }}>11. Contact information</h{{ $level }}>
<p>For questions about these terms, contact us at <a href="mailto:{{ config('app.contact_email') }}">{{ config('app.contact_email') }}</a>.</p>
