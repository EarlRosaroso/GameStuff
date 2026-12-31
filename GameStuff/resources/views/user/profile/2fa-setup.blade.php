<x-layout title="Set up two-factor authentication - GameStuff">
    <div class="sign-in stack">
        <header class="balance stack">
            <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Zm-3.5 9 2.5 2.5 4.5-5"/></svg>
            <h1>Set up two-factor authentication</h1>
            <p>Secure your account with email-based verification</p>
            <p id="stepText" role="status">Step 1 of 3</p>
            <ol class="steps">
                <li>Get started</li>
                <li>Enter your email</li>
                <li>Verify your email</li>
            </ol>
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

        <div id="step1">
            <div class="panel">
                <h2>Email-based two-factor authentication</h2>
                <p>Protect your GameStuff account by enabling two-factor authentication. When enabled, you'll receive a verification code via email whenever you sign in.</p>
                <ul class="activity">
                    <li>
                        <h3>Email verification</h3>
                        <p class="muted">Receive one-time codes sent directly to your email</p>
                    </li>
                    <li>
                        <h3>10-minute expiry</h3>
                        <p class="muted">Codes expire quickly for enhanced security</p>
                    </li>
                    <li>
                        <h3>Recovery codes</h3>
                        <p class="muted">Backup codes in case you can't access your email</p>
                    </li>
                </ul>
                <button type="button" class="btn primary" id="startButton" onclick="showStep(2)">Get started</button>
            </div>
        </div>

        <div id="step2" hidden>
            <form class="panel" method="POST" action="{{ route('two-factor.send-code') }}" id="emailForm" novalidate>
                @csrf
                <h2>Enter your email</h2>
                <div>
                    <label class="filter-label" for="email">Email address</label>
                    <input type="email" class="filter-input" id="email" name="email" value="{{ auth()->user()->email }}" autocomplete="email"
                        required aria-describedby="emailHint emailError" data-error="Please enter a valid email address">
                    <p class="form-errors" id="emailError"></p>
                </div>
                <p class="muted" id="emailHint">We'll send a 6-digit verification code to this address</p>
                <p class="form-errors" id="sendError" role="alert"></p>
                <div class="button-row">
                    <button type="submit" class="btn primary" id="sendButton" autocomplete="off">Send verification code</button>
                    <button type="button" class="btn" onclick="showStep(1)">Back</button>
                </div>
            </form>
        </div>

        <div id="step3" hidden>
            <form class="panel" method="POST" action="{{ route('two-factor.enable') }}" novalidate>
                @csrf
                <h2>Verify your email</h2>
                <p>We've sent a 6-digit verification code to <strong id="targetEmail"></strong>. Enter the code below:</p>
                <div>
                    <label class="filter-label" for="code">Verification code</label>
                    <input type="text" class="filter-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                        pattern="[0-9]{6}" required aria-describedby="codeError" data-error="Please enter a valid 6-digit code">
                    <p class="form-errors" id="codeError"></p>
                </div>
                <div class="button-row">
                    <button type="submit" class="btn primary" data-busy="Verifying..." autocomplete="off">Verify and enable 2FA</button>
                    <button type="button" class="btn" id="resendButton" autocomplete="off">Resend code</button>
                    <button type="button" class="btn" onclick="showStep(2)">Back</button>
                </div>
                <div>
                    <p id="resendStatus" role="status"></p>
                    <p class="form-errors" id="resendError" role="alert"></p>
                </div>
            </form>
        </div>
    </div>

    {{-- Before sign-in.js: its submit listener leaves a form alone that is already handled here --}}
    <script>
        const emailForm = document.getElementById('emailForm');
        const email = document.getElementById('email');
        const resendButton = document.getElementById('resendButton');
        const resendStatus = document.getElementById('resendStatus');
        const resendAt = new Date(0); // shared by all countdowns, so that they agree when a code is sent again from step 2

        function showStep(number) {
            const fields = ['startButton', 'email', 'code'];
            fields.forEach((_, i) => { document.getElementById(`step${i + 1}`).hidden = i + 1 !== number; });
            document.getElementById('stepText').textContent = `Step ${number} of 3`;
            document.getElementById(fields[number - 1]).focus();
        }

        // Returns the answer when a code was sent
        async function requestCode(url, button, problem) {
            const text = button.textContent;
            let data = null;
            button.disabled = true;
            button.textContent = 'Sending...';
            resendStatus.textContent = problem.textContent = '';
            try {
                const response = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: new FormData(emailForm) });
                data = await response.json();
            } catch (error) {
                console.error('Send error:', error);
            }
            button.disabled = false;
            button.textContent = text;
            if (data?.success) {
                resendAt.setTime(Date.now() + 60000);
                waitToResend(resendButton, resendAt);
                return data;
            }
            // Only our own refusals have success: false; other errors are not written for users
            problem.textContent = data?.success === false ? data.message : 'Failed to send verification code. Please try again.';
        }

        emailForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            email.value = email.value.trim().toLowerCase();
            if (!checkForm(emailForm)) return;
            const data = await requestCode("{{ route('two-factor.send-code') }}", document.getElementById('sendButton'), document.getElementById('sendError'));
            if (!data) return;
            document.getElementById('targetEmail').textContent = data.email;
            showStep(3);
        });

        resendButton.addEventListener('click', async () => {
            if (await requestCode("{{ route('two-factor.resend-code') }}", resendButton, document.getElementById('resendError'))) {
                resendStatus.textContent = 'New verification code sent!';
            }
        });
    </script>
    <script src="{{ asset('js/sign-in.js') }}"></script>
</x-layout>
