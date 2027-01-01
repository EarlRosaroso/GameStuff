<x-layout title="Privacy Policy - GameStuff">
    <div class="prose stack">
        <h1>Privacy Policy</h1>
        <p class="muted">Last updated: December 31, 2026</p>
        <p>This page says what GameStuff stores about you and why, who else receives it, and how to ask for deletion.</p>

        <h2>What we store</h2>
        <ul>
            <li><strong>Account:</strong> your username, email address and password. We use the email address for sign-in, codes, notices about your account and answers to your reports. The password is stored as a hash, not as readable text.</li>
            <li><strong>Two-factor authentication,</strong> if you turn it on: the email address for the codes, and your recovery codes.</li>
            <li><strong>Trusted devices,</strong> if you choose to remember a device: its IP address and browser details, so that it needs no code for 30 days. The record stays after that.</li>
            <li><strong>Steam ID:</strong> the Steam account you sign in with or link. We use it to sign you in, show your inventory and send trade offers. If you link another Steam account, we also keep the first Steam ID.</li>
            <li><strong>Profile:</strong> the picture, bio and location you add.</li>
            <li><strong>GCash number:</strong> the number you enter for each cash-out, so that we know where to send the money.</li>
            <li><strong>Money and trades:</strong> your GSCoins balance, top-ups, cash-outs, listings, bids, purchases, sales and ratings.</li>
            <li><strong>Chats:</strong> the messages you send and receive, and when they were seen.</li>
            <li><strong>Reports:</strong> the type, your description, your screenshot and the user you report, so that admins can check what happened.</li>
            <li><strong>Other records:</strong> your notifications, your watchlist, the users you block, and any mute or trade ban with its reason.</li>
            <li><strong>Server logs:</strong> technical records of what happens on the site. They can include your username and Steam ID and, for a bid, your IP address and browser details.</li>
        </ul>

        <h2>Who can see it</h2>
        <ul>
            <li>Everyone can see your profile: your username, picture, bio, location, profile code, rating and a link to your Steam profile, which contains your Steam ID.</li>
            <li>Listings show the seller's username. Auction pages show the username, amount and time of each bid, and tell everyone watching when a signed-in user opens or leaves the page. Buyers and sellers see each other's username.</li>
            <li>Admins can see your email address, Steam ID, GSCoins, trades, top-ups, cash-outs with the GCash number, reports, mutes and trade bans.</li>
            <li>Only admins can open the screenshots in reports. They have no public address.</li>
        </ul>

        <h2>Outside services that receive data</h2>
        <ul>
            <li><strong>PayMongo</strong> handles GCash payments. When you top up, it gets your username, your email address and the amount.</li>
            <li><strong>Steam</strong> handles Steam sign-in and trade offers. We send it your Steam ID to read your public name and inventory and to send you offers.</li>
            <li><strong>Our email provider</strong> delivers our emails, so it handles your email address and what the emails say.</li>
            <li><strong>OpenRouter</strong> passes searches to an AI model that ranks the results. When you search the market while signed in, it can get your search words and details of listed items. We do not add your username or email address.</li>
            <li><strong>jQuery, jsDelivr and Socket.IO</strong> host scripts for some pages, and Steam's servers host the item pictures. Your browser loads these files directly, so those servers see your IP address.</li>
        </ul>

        <h2>Cookies and browser storage</h2>
        <ul>
            <li>A session cookie keeps you signed in while you use the site, and a security cookie protects the forms.</li>
            <li>If you choose "Remember me", another cookie keeps you signed in for longer, and your browser saves your email address for the sign-in form.</li>
            <li>The sign-in code page saves in your browser when you last asked for a new code.</li>
        </ul>
        <p>GameStuff does not set advertising or tracking cookies.</p>

        <h2>How to ask for deletion</h2>
        <p>To ask us to delete your account or data, write to <a href="mailto:{{ config('app.contact_email') }}">{{ config('app.contact_email') }}</a> from the email address of your account. You cannot delete the account yourself on the site: a person handles each request.</p>
        <p>If you signed up with Steam and have not added an email address, first add one under Account settings in your profile.</p>
    </div>
</x-layout>
