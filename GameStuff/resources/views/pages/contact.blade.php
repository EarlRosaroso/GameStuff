<x-layout title="Contact - GameStuff">
    <div class="prose stack">
        <h1>Contact</h1>
        <p>Write to us at <a href="mailto:{{ config('app.contact_email') }}">{{ config('app.contact_email') }}</a>.</p>
        <p>Use email if you cannot sign in, have a question about a mute or trade ban, want your data deleted, or have a question about the <a href="{{ route('terms') }}">Terms of Service</a> or the <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>

        <h2>When to send a report instead</h2>
        <p>For a bug or a problem with a listing or purchase, send a <a href="{{ route('reports.create.general') }}">report</a>. You need to be signed in.</p>
        <p>To report a user, open their profile and choose "Report user".</p>

        <h2>Keep your account safe</h2>
        <p>Never send your password, a sign-in code, a recovery code or a GCash OTP to anyone. That includes emails to us, chats and reports.</p>
    </div>
</x-layout>
