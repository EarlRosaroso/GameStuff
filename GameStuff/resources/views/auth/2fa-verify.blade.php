<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Login - GameStuff</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            /* Gaming Marketplace Color Palette */
            --primary: #c42b48;
            --primary-dark: #a82439;
            --accent: #5c44a9;
            --accent-dark: #4a3690;
            --danger: #d9534f;
            --warning: #ffc107;
            
            /* Dark Theme Colors */
            --dark-bg: #19171b;
            --card-bg: #2a2730;
            --card-bg-light: #332e3c;
            --border: #3d3845;
            
            /* Text Colors */
            --text: #ffffff;
            --text-light: #e8e8eb;
            --text-muted: #a8a8b3;
            
            /* Design System */
            --radius: 12px;
            --radius-sm: 8px;
            --shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.6);
            --transition: all 0.2s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: var(--dark-bg);
            color: var(--text);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background elements */
        .bg-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .bg-element {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(196, 43, 72, 0.1) 0%, rgba(196, 43, 72, 0) 70%);
            animation: float 15s infinite linear;
        }

        .bg-element:nth-child(1) {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .bg-element:nth-child(2) {
            width: 150px;
            height: 150px;
            top: 70%;
            left: 80%;
            animation-delay: -5s;
        }

        .bg-element:nth-child(3) {
            width: 100px;
            height: 100px;
            top: 40%;
            left: 85%;
            animation-delay: -10s;
        }

        @keyframes float {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        .login-container {
            background-color: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
            position: relative;
            border: 1px solid var(--border);
            animation: slideUp 0.6s ease;
        }

        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(30px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 30px 20px;
            text-align: center;
            position: relative;
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,100 L100,0 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .logo-icon {
            font-size: 32px;
            margin-right: 10px;
            color: white;
        }

        .logo-text {
            font-size: 28px;
            font-weight: bold;
            color: white;
            font-family: 'Torus', sans-serif;
        }

        .login-header h2 {
            color: white;
            font-size: 22px;
            font-weight: 600;
            margin: 0;
            position: relative;
        }

        .text-muted {
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
            margin-top: 8px;
            position: relative;
        }

        .login-content {
            padding: 30px;
        }

        .input-group {
            margin-bottom: 20px;
            position: relative;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-light);
        }

        .input-group input {
            width: 100%;
            padding: 14px 15px;
            background-color: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 16px;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
            text-align: center;
            letter-spacing: 8px;
            font-weight: 600;
        }

        .input-group #recovery_code {
            padding-right: 40px;
            letter-spacing: 1px;
        }

        .input-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        /* Invalid input styling */
        .input-group input:invalid:not(:focus):not(:placeholder-shown) {
            border-color: var(--danger);
            box-shadow: 0 0 0 3px rgba(217, 83, 79, 0.15);
        }

        .input-group input:invalid:not(:focus):not(:placeholder-shown) + .input-icon {
            color: var(--danger);
        }

        .input-icon {
            position: absolute;
            right: 15px;
            top: 45px;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
        }

        .input-icon:hover {
            color: var(--primary);
        }

        /* Custom Validation Message */
        .validation-message {
            display: none;
            margin-top: 8px;
            padding: 10px 12px;
            background: rgba(217, 83, 79, 0.1);
            border: 1px solid rgba(217, 83, 79, 0.3);
            border-radius: var(--radius-sm);
            color: var(--danger);
            font-size: 0.85rem;
            font-weight: 500;
            animation: slideDown 0.3s ease;
            position: relative;
            padding-left: 35px;
        }

        .validation-message::before {
            content: '!';
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            background: var(--danger);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
            color: white;
        }

        .validation-message.show {
            display: block;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Shake animation for invalid fields */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .input-group.shake {
            animation: shake 0.5s ease;
        }

        /* Verification Info Box */
        .verification-info {
            margin-bottom: 25px;
        }

        .info-box {
            background: rgba(92, 68, 169, 0.1);
            border: 1px solid rgba(92, 68, 169, 0.3);
            border-radius: var(--radius);
            padding: 20px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }

        .info-box i {
            color: var(--accent);
            font-size: 24px;
            margin-top: 2px;
        }

        .info-box h4 {
            color: var(--text);
            margin-bottom: 8px;
            font-size: 16px;
            font-weight: 600;
        }

        .info-box p {
            color: var(--text-light);
            margin-bottom: 5px;
            font-size: 14px;
            line-height: 1.4;
        }

        /* Remember Device */
        .remember-device {
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: var(--radius-sm);
        }

        .remember-checkbox-group {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }

        .remember-device input {
            margin-right: 10px;
            accent-color: var(--primary);
        }

        .remember-device label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            color: var(--text-light);
            cursor: pointer;
        }

        .remember-device small {
            display: block;
            color: var(--text-muted);
            font-size: 12px;
            margin-left: 28px;
        }

        /* Code Actions */
        .code-actions {
            text-align: center;
            margin-bottom: 20px;
        }

        .code-actions p {
            color: var(--text-muted);
            font-size: 14px;
        }

        .code-actions button {
            margin-top: 8px;
            padding: 4px 8px;
            background: none;
            border: none;
            font: inherit;
            font-size: 14px;
            color: var(--text-light);
            text-decoration: underline;
            cursor: pointer;
        }

        .code-actions a {
            color: var(--primary);
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
        }

        .code-actions a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Verify Button Styles */
        .login-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
            position: relative;
            overflow: hidden;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .login-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(92, 68, 169, 0.4);
            background: linear-gradient(135deg, var(--accent) 0%, #5a3fa8 50%, var(--accent-dark) 100%);
        }

        .login-btn:hover::before {
            left: 100%;
        }

        .login-btn:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(92, 68, 169, 0.4);
        }

        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 8px rgba(92, 68, 169, 0.2);
        }

        .login-btn:disabled:hover {
            transform: none;
            box-shadow: 0 2px 8px rgba(92, 68, 169, 0.2);
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        }

        .btn-loading {
            pointer-events: none;
        }

        /* Back to Login */
        .back-to-login {
            text-align: center;
            margin-top: 20px;
        }

        .back-link {
            color: var(--text-muted);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            font-size: 14px;
            cursor: pointer;
        }

        .back-link:hover {
            color: var(--primary);
        }

        /* Message Styles */
        .error-message {
            background-color: rgba(217, 83, 79, 0.1);
            border-left: 4px solid var(--danger);
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
            animation: shake 0.5s ease;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .error-message i {
            color: var(--danger);
            margin-top: 2px;
        }

        .success-message {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid #28a745;
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .success-message i {
            color: #28a745;
            margin-top: 2px;
        }

        /* Animation for form elements */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-content > * {
            animation: fadeIn 0.5s ease forwards;
            opacity: 0;
        }

        .login-content > *:nth-child(1) { animation-delay: 0.1s; }
        .login-content > *:nth-child(2) { animation-delay: 0.2s; }
        .login-content > *:nth-child(3) { animation-delay: 0.3s; }
        .login-content > *:nth-child(4) { animation-delay: 0.4s; }
        .login-content > *:nth-child(5) { animation-delay: 0.5s; }
        .login-content > *:nth-child(6) { animation-delay: 0.6s; }
        .login-content > *:nth-child(7) { animation-delay: 0.7s; }

        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
            backdrop-filter: blur(8px);
            animation: fadeIn 0.2s ease;
        }

        .modal.hidden {
            display: none;
        }

        .modal-content {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            max-width: 400px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: var(--shadow-lg);
            animation: modalSlideUp 0.3s ease;
        }

        @keyframes modalSlideUp {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            text-align: center;
        }

        .warning-modal .modal-icon {
            color: var(--warning);
        }

        .modal-content h3 {
            font-family: 'Torus', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
            text-align: center;
        }

        .modal-content p {
            color: var(--text-light);
            line-height: 1.6;
            margin-bottom: 25px;
            text-align: center;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .modal-actions .btn {
            flex: 1;
            justify-content: center;
            padding: 12px 20px;
            font-weight: 600;
            font-size: 0.95rem;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modal-cancel-btn {
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .modal-cancel-btn:hover {
            background: var(--card-bg);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .modal-confirm-btn {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .modal-confirm-btn:hover {
            background: linear-gradient(135deg, var(--accent) 0%, #5a3fa8 50%, var(--accent-dark) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .login-container {
                max-width: 100%;
            }
            
            .login-content {
                padding: 20px;
            }
            
            .login-header {
                padding: 20px;
            }
            
            .logo-text {
                font-size: 24px;
            }
            
            .login-header h2 {
                font-size: 20px;
            }
            
            .info-box {
                flex-direction: column;
                text-align: center;
            }
            
            .input-group input {
                letter-spacing: 6px;
                font-size: 18px;
            }

            .modal-content {
                padding: 20px;
            }

            .modal-actions {
                flex-direction: column;
            }
        }

        /* Loading animation */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .fa-spinner {
            animation: spin 1s linear infinite;
        }

        /* Custom font for Torus */
        @font-face {
            font-family: 'Torus';
            src: url('https://ext.same-assets.com/73163599/1741113468.bin') format('woff2');
            font-weight: 400;
            font-display: swap;
        }

        @font-face {
            font-family: 'Torus';
            src: url('https://ext.same-assets.com/73163599/1136468793.bin') format('woff2');
            font-weight: 600;
            font-display: swap;
        }
    </style>
</head>
<body>
    <!-- Animated background elements -->
    <div class="bg-elements">
        <div class="bg-element"></div>
        <div class="bg-element"></div>
        <div class="bg-element"></div>
    </div>

    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <i class="fas fa-gamepad logo-icon"></i>
                <div class="logo-text">GameStuff</div>
            </div>
            <h2>Verify Your Identity</h2>
            <p class="text-muted">Two-factor authentication is enabled for your account</p>
        </div>

        <div class="login-content">
            <!-- Display Messages -->
            @if (session('status'))
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <!-- 2FA Verification Form -->
            <form method="POST" action="{{ route('2fa.verify') }}" id="verifyForm" novalidate>
                @csrf
                
                <!-- Add hidden fields to maintain session data -->
                <input type="hidden" name="email" value="{{ old('email', session('2fa_email')) }}">
                <input type="hidden" name="password" value="{{ session('2fa_password') }}">
                
                <div class="verification-info">
                    <div class="info-box">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <h4>Security Verification</h4>
                            <p>Enter the 6-digit code from your email, or use a recovery code.</p>
                            <p class="text-muted">Emailed codes expire after 10 minutes.</p>
                        </div>
                    </div>
                </div>

                @php($recovery = $errors->has('recovery_code'))
                <div class="input-group" id="code-group" {{ $recovery ? 'hidden' : '' }}>
                    <label for="code">Verification Code</label>
                    <input type="text" 
                           id="code" 
                           name="code" 
                           required 
                           maxlength="6" 
                           pattern="[0-9]{6}"
                           placeholder="Enter 6-digit code"
                           class="verification-code"
                           value="{{ is_string(old('code')) ? old('code') : '' }}"
                           @disabled($recovery)>
                    <i class="fas fa-key input-icon"></i>
                    <div class="validation-message" id="code-validation">
                        Please enter a valid 6-digit verification code
                    </div>
                </div>

                <div class="input-group" id="recovery-group" {{ $recovery ? '' : 'hidden' }}>
                    <label for="recovery_code">Recovery Code</label>
                    <input type="text"
                           id="recovery_code"
                           name="recovery_code"
                           required
                           pattern=".*\S.*"
                           placeholder="Enter a recovery code"
                           autocomplete="off"
                           autocapitalize="none"
                           spellcheck="false"
                           @disabled(!$recovery)>
                    <i class="fas fa-life-ring input-icon"></i>
                    <div class="validation-message">
                        Please enter one of your recovery codes
                    </div>
                </div>

                <!-- Remember Device Checkbox -->
                <div class="remember-device">
                    <div class="remember-checkbox-group">
                        <input type="checkbox" id="remember_device" name="remember_device" value="1" {{ old('remember_device') ? 'checked' : '' }}>
                        <label for="remember_device">
                            <i class="fas fa-lock"></i>
                            Remember this device for 30 days
                        </label>
                    </div>
                    <small class="text-muted">You won't need to verify again on this device for 30 days</small>
                </div>

                <div class="code-actions">
                    <p class="text-muted">
                        Didn't receive the code? 
                        <a href="javascript:void(0);" onclick="resendCode()" id="resend-link">
                            Resend code
                        </a>
                        <span id="countdown" style="display: none;"> (Wait <span id="countdown-time">60</span>s)</span>
                    </p>
                    <button type="button" id="recoveryToggle">Use a recovery code</button>
                </div>

                <button type="submit" class="login-btn" id="verifyButton">
                    <i class="fas fa-check"></i> Verify & Continue
                </button>

                <div class="back-to-login">
                    <a href="javascript:void(0);" class="back-link" id="backToLoginBtn">
                        <i class="fas fa-arrow-left"></i> Back to Login
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Back to Login Confirmation Modal -->
    <div id="backToLoginModal" class="modal hidden">
        <div class="modal-content warning-modal">
            <div class="modal-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3>Cancel Verification?</h3>
            <p>Are you sure you want to go back to login? This will cancel the current verification process and you'll need to start over.</p>
            <div class="modal-actions">
                <button class="btn modal-cancel-btn" id="cancelBackBtn">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button class="btn modal-confirm-btn" id="confirmBackBtn">
                    <i class="fas fa-check"></i> Yes, Go Back
                </button>
            </div>
        </div>
    </div>

    <script>
        let canResend = true;
        let resendCountdown = null;

        document.addEventListener('DOMContentLoaded', function() {
            const codeInput = document.getElementById('code');
            const verifyForm = document.getElementById('verifyForm');
            const verifyButton = document.getElementById('verifyButton');
            const backToLoginBtn = document.getElementById('backToLoginBtn');
            const backToLoginModal = document.getElementById('backToLoginModal');
            const cancelBackBtn = document.getElementById('cancelBackBtn');
            const confirmBackBtn = document.getElementById('confirmBackBtn');
            const codeValidation = document.getElementById('code-validation');
            const codeGroup = document.getElementById('code-group');
            const recoveryInput = document.getElementById('recovery_code');
            const recoveryGroup = document.getElementById('recovery-group');
            const recoveryToggle = document.getElementById('recoveryToggle');
            
            // Auto-format code input
            codeInput.addEventListener('input', function(e) {
                // Remove non-numeric characters
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // Clear validation when user types
                if (this.validity.valid) {
                    codeValidation.classList.remove('show');
                }
                
                // Auto-submit when 6 digits are entered
                if (this.value.length === 6) {
                    verifyForm.submit();
                }
            });
            
            // Custom validation handling
            function validateCode(input) {
                const validation = input.parentElement.querySelector('.validation-message');
                if (!input.validity.valid) {
                    validation.classList.add('show');
                    input.parentElement.classList.add('shake');
                    setTimeout(() => {
                        input.parentElement.classList.remove('shake');
                    }, 500);
                    return false;
                } else {
                    validation.classList.remove('show');
                    return true;
                }
            }

            // Real-time validation
            codeInput.addEventListener('blur', function() {
                validateCode(codeInput);
            });

            // Only the visible field is enabled, so only that one is submitted
            function showRecovery(show) {
                recoveryGroup.hidden = recoveryInput.disabled = !show;
                codeGroup.hidden = codeInput.disabled = show;
                recoveryToggle.textContent = show ? 'Use the emailed code' : 'Use a recovery code';
                (show ? recoveryInput : codeInput).focus();
                document.querySelectorAll('.validation-message').forEach(message => message.classList.remove('show'));
            }

            recoveryToggle.addEventListener('click', () => showRecovery(recoveryInput.disabled));
            // Keep the focus until the click: the blur message would move the button away from the pointer
            recoveryToggle.addEventListener('mousedown', e => e.preventDefault());

            // Form submission validation
            verifyForm.addEventListener('submit', function(e) {
                const input = recoveryInput.disabled ? codeInput : recoveryInput;
                let isValid = true;
                
                // Validate code
                if (!validateCode(input)) {
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                    input.focus();
                    return;
                }
                
                // If validation passes, show loading state
                verifyButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
                verifyButton.disabled = true;
                verifyButton.classList.add('btn-loading');
            });
            
            // Focus on the visible input
            showRecovery(!recoveryGroup.hidden);

            // Back to Login Modal Handling
            backToLoginBtn.addEventListener('click', function() {
                backToLoginModal.classList.remove('hidden');
            });

            cancelBackBtn.addEventListener('click', function() {
                backToLoginModal.classList.add('hidden');
            });

            confirmBackBtn.addEventListener('click', function() {
                window.location.href = "{{ route('login') }}";
            });

            // Close modal when clicking outside
            backToLoginModal.addEventListener('click', function(e) {
                if (e.target === backToLoginModal) {
                    backToLoginModal.classList.add('hidden');
                }
            });

            // Escape key to close modal
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !backToLoginModal.classList.contains('hidden')) {
                    backToLoginModal.classList.add('hidden');
                }
            });

            // Check if we should start countdown (if page was reloaded after recent resend)
            const lastResend = localStorage.getItem('2fa_last_resend');
            if (lastResend && Date.now() - lastResend < 60000) {
                startCountdown();
            }

            // Interactive background element movement on mouse move
            document.addEventListener('mousemove', function(e) {
                const bgElements = document.querySelectorAll('.bg-element');
                const mouseX = e.clientX / window.innerWidth;
                const mouseY = e.clientY / window.innerHeight;
                
                bgElements.forEach((element, index) => {
                    const speed = (index + 1) * 0.5;
                    const x = (mouseX - 0.5) * 20 * speed;
                    const y = (mouseY - 0.5) * 20 * speed;
                    
                    element.style.transform = `translate(${x}px, ${y}px) rotate(${x}deg)`;
                });
            });
        });

        // Resend verification code
        function resendCode() {
            if (!canResend) return;

            const resendLink = document.getElementById('resend-link');
            const verifyForm = document.getElementById('verifyForm');
            const formData = new FormData(verifyForm);

            // Show loading state
            resendLink.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            resendLink.style.pointerEvents = 'none';
            resendLink.style.opacity = '0.6';

            fetch('{{ route("2fa.resend") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    email: formData.get('email'),
                    _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Store resend time
                    localStorage.setItem('2fa_last_resend', Date.now());
                    
                    // Show success message
                    showTempMessage('New verification code sent!', 'success');
                    startCountdown();
                } else {
                    throw new Error(data.message || 'Failed to resend code');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showTempMessage('Failed to resend code. Please try again.', 'error');
                resetResendLink();
            })
            .finally(() => {
                // Reset link text
                resendLink.textContent = 'Resend code';
            });
        }

        function resetResendLink() {
            const resendLink = document.getElementById('resend-link');
            resendLink.style.pointerEvents = 'auto';
            resendLink.style.opacity = '1';
            resendLink.textContent = 'Resend code';
        }

        function showTempMessage(message, type) {
            const messageDiv = document.createElement('div');
            messageDiv.className = type === 'success' ? 'success-message' : 'error-message';
            messageDiv.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i> ${message}`;
            messageDiv.style.marginBottom = '1rem';
            
            const loginContent = document.querySelector('.login-content');
            loginContent.insertBefore(messageDiv, loginContent.firstChild);
            
            // Remove message after 5 seconds
            setTimeout(() => {
                messageDiv.remove();
            }, 5000);
        }

        // Countdown timer for resend
        function startCountdown() {
            canResend = false;
            const countdown = document.getElementById('countdown');
            const countdownTime = document.getElementById('countdown-time');
            const resendLink = document.getElementById('resend-link');
            
            countdown.style.display = 'inline';
            resendLink.style.pointerEvents = 'none';
            resendLink.style.opacity = '0.6';

            let timeLeft = 60;
            countdownTime.textContent = timeLeft;
            
            // Clear existing countdown
            if (resendCountdown) {
                clearInterval(resendCountdown);
            }
            
            resendCountdown = setInterval(() => {
                timeLeft--;
                countdownTime.textContent = timeLeft;
                
                if (timeLeft <= 0) {
                    clearInterval(resendCountdown);
                    countdown.style.display = 'none';
                    resetResendLink();
                    canResend = true;
                    localStorage.removeItem('2fa_last_resend');
                }
            }, 1000);
        }

        // Handle page visibility changes
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                // Page became visible again, check if we need to resume countdown
                const lastResend = localStorage.getItem('2fa_last_resend');
                if (lastResend) {
                    const timePassed = Date.now() - parseInt(lastResend);
                    const timeLeft = Math.max(0, 60 - Math.floor(timePassed / 1000));
                    
                    if (timeLeft > 0) {
                        startCountdown();
                        // Set the correct time left
                        document.getElementById('countdown-time').textContent = timeLeft;
                    } else {
                        localStorage.removeItem('2fa_last_resend');
                    }
                }
            }
        });
    </script>
</body>
</html>