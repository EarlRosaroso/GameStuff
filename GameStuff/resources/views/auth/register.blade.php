<x-layout title="Register - GameStuff">
    <div class="sign-in stack">
        <header class="balance stack">
            <svg class="pile" aria-hidden="true" viewBox="0 0 32 32"><path d="M26 9.8 16 4 5.6 10v12L16 28l10.4-6v-6H17" fill="none" stroke="currentColor" stroke-width="5"/><path d="m16 12.6 3.4 3.4-3.4 3.4-3.4-3.4Z" fill="currentColor"/></svg>
            <h1>Join our community</h1>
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

        <form class="panel" method="POST" action="{{ route('register') }}" id="registerForm" novalidate>
            @csrf
            <div>
                <label class="filter-label" for="username">Username</label>
                <input type="text" class="filter-input" id="username" name="username" value="{{ old('username') }}" autocomplete="username"
                    required aria-describedby="usernameError" data-error="Please enter a username">
                <p class="form-errors" id="usernameError"></p>
            </div>
            <div>
                <label class="filter-label" for="email">Email address</label>
                <input type="email" class="filter-input" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                    required aria-describedby="emailError" data-error="Please enter a valid email address">
                <p class="form-errors" id="emailError"></p>
            </div>
            <div>
                <label class="filter-label" for="password" id="passwordLabel">Password</label>
                <div class="button-row">
                    <input type="password" class="filter-input" id="password" name="password" autocomplete="new-password"
                        required aria-describedby="passwordError strengthText" data-error="Please enter a password">
                    <button type="button" class="btn" id="passwordReveal" data-reveals="password" aria-labelledby="passwordReveal passwordLabel">Show</button>
                </div>
                <p class="form-errors" id="passwordError"></p>
                <p class="muted" id="strengthText">Password strength</p>
            </div>
            <div>
                <label class="filter-label" for="password_confirmation" id="confirmLabel">Confirm password</label>
                <div class="button-row">
                    <input type="password" class="filter-input" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                        required aria-describedby="password_confirmationError" data-error="Please confirm your password">
                    <button type="button" class="btn" id="confirmReveal" data-reveals="password_confirmation" aria-labelledby="confirmReveal confirmLabel">Show</button>
                </div>
                <p class="form-errors" id="password_confirmationError"></p>
            </div>
            <button type="submit" class="btn primary">Create account</button>
        </form>

        <p>Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
        <p><a href="{{ route('home') }}">Back to homepage</a></p>
    </div>

    <x-modal id="termsModal" title="Terms of Service">
        <div class="terms stack" id="termsText" tabindex="0" role="region" aria-labelledby="termsModalTitle">
            <x-terms level="3" />

            <p class="muted">Please read through all terms and scroll to the bottom to continue</p>
        </div>
        <p><a href="{{ route('terms') }}" target="_blank">Open the terms in a new tab</a></p>
        <div class="modal-buttons">
            <button type="submit" form="registerForm" class="modal-btn primary hidden" id="agreeButton" data-busy="Creating account..." autocomplete="off">I agree, create account</button>
            <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
        </div>
    </x-modal>

    {{-- Before sign-in.js: its listeners need the validity set here, and only send the form when the terms are accepted --}}
    <script>
        const registerForm = document.getElementById('registerForm');
        const password = document.getElementById('password');
        const confirmation = document.getElementById('password_confirmation');
        const termsText = document.getElementById('termsText');
        const agreeButton = document.getElementById('agreeButton');

        function showStrength() {
            const rules = [/.{8}/, /[a-z].*[A-Z]|[A-Z].*[a-z]/, /\d/, /[^a-zA-Z\d]/];
            const strength = rules.filter((rule) => rule.test(password.value)).length;
            document.getElementById('strengthText').textContent = `${['Weak', 'Weak', 'Fair', 'Good', 'Strong'][strength]} password`;
        }

        function comparePasswords() {
            confirmation.setCustomValidity(confirmation.value === password.value ? '' : 'Passwords do not match');
        }
        password.addEventListener('input', () => {
            showStrength();
            comparePasswords();
            if (confirmation.value) checkField(confirmation);
        });
        confirmation.addEventListener('input', comparePasswords);

        // Also when the terms fit without scrolling
        function showAgree() {
            if (termsText.scrollTop + termsText.clientHeight >= termsText.scrollHeight - 10) agreeButton.classList.remove('hidden');
        }
        termsText.addEventListener('scroll', showAgree);
        window.addEventListener('resize', showAgree);

        registerForm.addEventListener('submit', (e) => {
            if (e.submitter === agreeButton) return;
            e.preventDefault();
            if (!checkForm(registerForm)) return;
            agreeButton.classList.add('hidden');
            document.getElementById('termsModal').showModal();
            termsText.scrollTop = 0;
            showAgree();
        });
    </script>
    <script src="{{ asset('js/sign-in.js') }}"></script>
</x-layout>
