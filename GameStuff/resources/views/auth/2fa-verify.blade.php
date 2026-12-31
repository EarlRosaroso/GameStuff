<x-layout title="Verify login - GameStuff">
    @php($recovery = $errors->has('recovery_code'))
    <div class="sign-in stack">
        <header class="balance stack">
            <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Zm-3.5 9 2.5 2.5 4.5-5"/></svg>
            <h1>Verify your identity</h1>
            <p>Two-factor authentication is enabled for your account.</p>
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

        <form class="panel" method="POST" action="{{ route('2fa.verify') }}" id="verifyForm" novalidate>
            @csrf
            <p>Enter the 6-digit code from your email, or use a recovery code. Emailed codes expire after 10 minutes.</p>

            <div id="code-group" {{ $recovery ? 'hidden' : '' }}>
                <label class="filter-label" for="code">Verification code</label>
                <input type="text" class="filter-input" id="code" name="code" value="{{ is_string(old('code')) ? old('code') : '' }}"
                    inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required @disabled($recovery)
                    aria-describedby="codeError" data-error="Please enter a valid 6-digit verification code">
                <p class="form-errors" id="codeError"></p>
            </div>
            <div id="recovery-group" {{ $recovery ? '' : 'hidden' }}>
                <label class="filter-label" for="recovery_code">Recovery code</label>
                <input type="text" class="filter-input" id="recovery_code" name="recovery_code" autocomplete="off" autocapitalize="none"
                    spellcheck="false" pattern=".*\S.*" required @disabled(!$recovery)
                    aria-describedby="recovery_codeError" data-error="Please enter one of your recovery codes">
                <p class="form-errors" id="recovery_codeError"></p>
            </div>

            <label class="check">
                <input type="checkbox" name="remember_device" value="1" @checked(old('remember_device'))>
                Remember this device for 30 days
            </label>
            <button type="submit" class="btn primary" data-busy="Verifying..." autocomplete="off">Verify and continue</button>
            <div class="button-row">
                <button type="button" class="btn" id="resendButton" autocomplete="off">Resend code</button>
                <button type="button" class="btn" id="recoveryToggle">Use a recovery code</button>
            </div>
            <div>
                <p id="resendStatus" role="status"></p>
                <p class="form-errors" id="resendError" role="alert"></p>
            </div>
        </form>

        <button type="button" class="btn" id="backToLogin">Back to login</button>
    </div>

    <x-modal id="backToLoginModal" title="Cancel verification?">
        <p>Are you sure you want to go back to login? This will cancel the current verification process and you'll need to start over.</p>
        <div class="modal-buttons">
            <a href="{{ route('login') }}" class="modal-btn primary">Yes, go back</a>
            <button type="button" class="modal-btn secondary" onclick="this.closest('dialog').close()">Cancel</button>
        </div>
    </x-modal>

    <script src="{{ asset('js/sign-in.js') }}"></script>
    <script>
        const verifyForm = document.getElementById('verifyForm');
        const codeGroup = document.getElementById('code-group');
        const recoveryInput = document.getElementById('recovery_code');
        const recoveryGroup = document.getElementById('recovery-group');
        const recoveryToggle = document.getElementById('recoveryToggle');
        const resendButton = document.getElementById('resendButton');
        const resendStatus = document.getElementById('resendStatus');
        const resendError = document.getElementById('resendError');

        // Only the visible field is enabled, so only that one is submitted
        function showRecovery(show) {
            recoveryGroup.hidden = recoveryInput.disabled = !show;
            codeGroup.hidden = codeInput.disabled = show;
            recoveryToggle.textContent = show ? 'Use the emailed code' : 'Use a recovery code';
            (show ? recoveryInput : codeInput).focus();
            [codeInput, recoveryInput].forEach((input) => showFieldError(input, ''));
        }

        recoveryToggle.addEventListener('click', () => showRecovery(recoveryInput.disabled));
        showRecovery(!recoveryGroup.hidden);

        // Kept in the browser, so that a reload does not end the countdown
        let lastResend = 0;

        function continueCountdown() {
            try {
                lastResend = Math.max(lastResend, Number(localStorage.getItem('2fa_last_resend')));
            } catch { /* storage is blocked: only a reload ends the countdown */ }
            waitToResend(resendButton, lastResend + 60000);
        }

        async function resendCode() {
            resendButton.disabled = true;
            resendButton.textContent = 'Sending...';
            resendStatus.textContent = resendError.textContent = '';
            try {
                const response = await fetch("{{ route('2fa.resend') }}", {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': verifyForm.elements._token.value, 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (data.success) {
                    resendStatus.textContent = 'New verification code sent!';
                    lastResend = Date.now();
                    try {
                        localStorage.setItem('2fa_last_resend', lastResend);
                    } catch { /* storage is blocked, but the code was sent */ }
                } else {
                    // Only our own refusals have success: false; other errors are not written for users
                    resendError.textContent = data.success === false ? data.message : 'Failed to resend code. Please try again.';
                }
            } catch (error) {
                console.error('Resend error:', error);
                resendError.textContent = 'Failed to resend code. Please try again.';
            }
            continueCountdown();
        }

        resendButton.addEventListener('click', resendCode);
        continueCountdown();

        document.getElementById('backToLogin').addEventListener('click', () => document.getElementById('backToLoginModal').showModal());
    </script>
</x-layout>
