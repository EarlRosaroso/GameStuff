<x-layout title="Verify account change - GameStuff">
    <div class="sign-in stack">
        <header class="balance stack">
            <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 6h18v13H3V6Zm0 1 9 7 9-7"/></svg>
            <h1>Verify account change</h1>
            <p>Confirm your request to change your <strong>{{ $changeType }}</strong>.</p>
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

        <form class="panel" method="POST" action="{{ route('account.verify.submit') }}" novalidate>
            @csrf
            {{-- Mask the email like j*****e@gmail.com --}}
            <p>We've sent a 6-digit code to your {{ $newEmail ? 'new' : 'current' }} email address: <strong>{{ preg_replace('/^(.)(.*?)(.?@[^@]*)$/u', '$1*****$3', $email) }}</strong></p>
            <div>
                <label class="filter-label" for="code">Verification code</label>
                <input type="text" class="filter-input" id="code" name="code" value="{{ old('code') }}" inputmode="numeric"
                    autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus
                    aria-describedby="codeError" data-error="Please enter the 6-digit verification code">
                <p class="form-errors" id="codeError"></p>
            </div>
            <button type="submit" class="btn primary" data-busy="Verifying..." autocomplete="off">{{ $changeType === 'email' && !$newEmail ? 'Verify and continue' : 'Verify and complete change' }}</button>
        </form>

        <form class="stack" method="POST" action="{{ route('account.resend.code') }}">
            @csrf
            <p class="muted">Still waiting for the code?</p>
            <button type="submit" class="btn" id="resendButton" data-busy="Sending..." autocomplete="off">Resend code</button>
        </form>
    </div>

    <script src="{{ asset('js/sign-in.js') }}"></script>
    {{-- The status says that a code was just sent --}}
    @if (session('status'))
        <script>
            waitToResend(document.getElementById('resendButton'), Date.now() + 60000);
        </script>
    @endif
</x-layout>
