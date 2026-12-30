<x-layout title="Login - GameStuff">
    <div class="sign-in stack">
        <header class="balance stack">
            <svg class="pile" aria-hidden="true" viewBox="0 0 32 32"><path d="M26 9.8 16 4 5.6 10v12L16 28l10.4-6v-6H17" fill="none" stroke="currentColor" stroke-width="5"/><path d="m16 12.6 3.4 3.4-3.4 3.4-3.4-3.4Z" fill="currentColor"/></svg>
            <h1>Welcome back</h1>
            <p>Trade, collect, and upgrade your gaming inventory</p>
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

        <form class="panel" method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
            @csrf
            <div>
                <label class="filter-label" for="email">Email address</label>
                <input type="email" class="filter-input" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                    required aria-describedby="emailError" data-error="Please enter a valid email address">
                <p class="form-errors" id="emailError"></p>
            </div>
            <div>
                <label class="filter-label" for="password" id="passwordLabel">Password</label>
                <div class="button-row">
                    <input type="password" class="filter-input" id="password" name="password" autocomplete="current-password"
                        required aria-describedby="passwordError" data-error="Please enter your password">
                    <button type="button" class="btn" id="passwordReveal" data-reveals="password" aria-labelledby="passwordReveal passwordLabel">Show</button>
                </div>
                <p class="form-errors" id="passwordError"></p>
            </div>
            <label class="check">
                <input type="checkbox" id="remember" name="remember" @checked(old('remember'))>
                Remember me
            </label>
            <button type="submit" class="btn primary" data-busy="Signing in..." autocomplete="off">Sign in</button>
            <a href="{{ route('password.verify.form') }}">Forgot your password?</a>
        </form>

        <p class="or">or</p>
        <a href="{{ route('steam.login') }}" class="btn steam">
            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm3 4.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Zm-6 6a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm1.7 1 2.3-2.5M3.3 13.5 7 15"/></svg>
            Sign in with Steam
        </a>
        <p>Don't have an account? <a href="{{ route('register') }}">Create new account</a></p>
        <p><a href="{{ route('home') }}">Back to homepage</a></p>
    </div>

    <script src="{{ asset('js/sign-in.js') }}"></script>
    <script>
        const emailInput = document.getElementById('email');
        const rememberCheckbox = document.getElementById('remember');

        // Older versions of this page saved the password here
        localStorage.removeItem('rememberedPassword');

        const savedEmail = localStorage.getItem('rememberedEmail');
        if (savedEmail) {
            emailInput.value = savedEmail;
            rememberCheckbox.checked = true;
        }

        document.getElementById('loginForm').addEventListener('submit', () => {
            const email = emailInput.value;
            if (rememberCheckbox.checked) {
                localStorage.setItem('rememberedEmail', email);
            } else {
                localStorage.removeItem('rememberedEmail');
            }
        });
    </script>
</x-layout>
