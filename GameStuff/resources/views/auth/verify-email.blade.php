<x-layout title="Verify email - GameStuff">
    <div class="sign-in stack">
        <header class="balance stack">
            <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 6h18v13H3V6Zm0 1 9 7 9-7"/></svg>
            <h1>Verify your email</h1>
        </header>

        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        @if (session('error') || $errors->any())
            <div class="notice error" role="alert">
                @foreach (array_unique(array_filter([session('error'), ...$errors->all()])) as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif

        <form class="panel" method="POST" action="{{ route('register.verify.code') }}" novalidate>
            @csrf
            <p>We sent a 6-digit code to <strong>{{ $email }}</strong>. Enter it below to complete your account creation.</p>
            <div>
                <label class="filter-label" for="code">Verification code</label>
                <input type="text" class="filter-input" id="code" name="code" value="{{ old('code') }}" inputmode="numeric"
                    autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus
                    aria-describedby="codeError" data-error="Please enter the 6-digit verification code">
                <p class="form-errors" id="codeError"></p>
            </div>
            <button type="submit" class="btn primary" data-busy="Verifying..." autocomplete="off">Verify and create account</button>
        </form>

        <form class="stack" method="POST" action="{{ route('register.resend.code') }}">
            @csrf
            <button type="submit" class="btn" data-busy="Sending..." autocomplete="off">Resend code</button>
        </form>
    </div>

    <script src="{{ asset('js/sign-in.js') }}"></script>
</x-layout>
