<x-layout title="Login through Email - GameStuff">
    <div class="sign-in stack">
        <header class="balance stack">
            <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 6h18v13H3V6Zm0 1 9 7 9-7"/></svg>
            <h1>Login through email</h1>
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

        <form class="panel" method="POST" action="{{ route('password.send.code') }}" novalidate>
            @csrf
            <h2>Login without password</h2>
            <p class="muted">Enter your email to receive a verification code.</p>
            <div>
                <label class="filter-label" for="email">Email address</label>
                <input type="email" class="filter-input" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                    required aria-describedby="emailError" data-error="Please enter a valid email address">
                <p class="form-errors" id="emailError"></p>
            </div>
            <button type="submit" class="btn primary" data-busy="Sending code..." autocomplete="off">Send verification code</button>
        </form>

        <form class="panel" method="POST" action="{{ route('password.verify.code') }}" novalidate>
            @csrf
            <h2>Verify code</h2>
            <div>
                <label class="filter-label" for="code">Verification code</label>
                <input type="text" class="filter-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code"
                    maxlength="6" pattern="[0-9]{6}" required @if (session('status') || $errors->has('code')) autofocus @endif
                    aria-describedby="codeError" data-error="Please enter the 6-digit verification code">
                <p class="form-errors" id="codeError"></p>
            </div>
            <button type="submit" class="btn primary" data-busy="Verifying..." autocomplete="off">Verify and login</button>
        </form>

        <p><a href="{{ route('home') }}">Back to homepage</a></p>
    </div>

    <script src="{{ asset('js/sign-in.js') }}"></script>
</x-layout>
