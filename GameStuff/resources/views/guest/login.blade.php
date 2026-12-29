<x-layout title="Login - GameStuff">
    <div class="sign-in stack">
        <h1>Welcome back</h1>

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

        <a href="{{ route('steam.login') }}" class="btn">Sign in with Steam</a>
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
