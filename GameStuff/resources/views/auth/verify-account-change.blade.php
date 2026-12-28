<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Account Change - GameStuff</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --success: #28a745;
            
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

        .verify-container {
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

        .verify-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 30px 20px;
            text-align: center;
            position: relative;
        }

        .verify-header::before {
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

        .verify-header h2 {
            color: white;
            font-size: 22px;
            font-weight: 600;
            margin: 0;
            position: relative;
        }

        .verify-content {
            padding: 30px;
        }

        .info-box {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: rgba(92, 68, 169, 0.1);
            border: 1px solid var(--accent);
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            text-align: center;
            justify-content: center;
            flex-direction: column;
        }

        .info-box i {
            font-size: 2rem;
            color: var(--accent);
            margin-bottom: 0.5rem;
        }

        .info-box-content {
            text-align: center;
        }

        .info-box-content h4 {
            margin: 0 0 0.5rem 0;
            color: var(--text-light);
            font-weight: 600;
        }

        .info-box-content p {
            margin: 0.25rem 0;
            color: var(--text);
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .email-highlight {
            color: var(--primary);
            font-weight: 600;
            background: rgba(196, 43, 72, 0.1);
            padding: 4px 12px;
            border-radius: var(--radius-sm);
            border: 1px solid rgba(196, 43, 72, 0.3);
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
            font-size: 18px;
            transition: var(--transition);
            text-align: center;
            letter-spacing: 8px;
            font-family: 'Courier New', monospace;
            font-weight: bold;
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

        /* Improved Button Styles */
        .verification-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--success) 0%, #218838 100%);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
            position: relative;
            overflow: hidden;
        }

        .verification-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .verification-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
            background: linear-gradient(135deg, var(--success) 0%, #1e7e34 50%, #218838 100%);
        }

        .verification-btn:hover::before {
            left: 100%;
        }

        .verification-btn:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }

        .verification-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);
        }

        .resend-btn {
            width: 100%;
            padding: 12px;
            background-color: transparent;
            color: var(--text-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-size: 14px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .resend-btn:hover {
            background-color: rgba(255, 255, 255, 0.05);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .resend-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .success-message {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid var(--success);
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
            animation: fadeIn 0.5s ease;
        }

        .error-message {
            background-color: rgba(217, 83, 79, 0.1);
            border-left: 4px solid var(--danger);
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
            animation: shake 0.5s ease;
        }

        /* Animation for form elements */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .verify-content > * {
            animation: fadeIn 0.5s ease forwards;
            opacity: 0;
        }

        .verify-content > *:nth-child(1) { animation-delay: 0.1s; }
        .verify-content > *:nth-child(2) { animation-delay: 0.2s; }
        .verify-content > *:nth-child(3) { animation-delay: 0.3s; }
        .verify-content > *:nth-child(4) { animation-delay: 0.4s; }
        .verify-content > *:nth-child(5) { animation-delay: 0.5s; }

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

        /* Responsive Design */
        @media (max-width: 480px) {
            .verify-container {
                max-width: 100%;
            }
            
            .verify-content {
                padding: 20px;
            }
            
            .verify-header {
                padding: 20px;
            }
            
            .logo-text {
                font-size: 24px;
            }
            
            .verify-header h2 {
                font-size: 20px;
            }
            
            .input-group input {
                letter-spacing: 6px;
                font-size: 16px;
            }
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

    <div class="verify-container">
        <div class="verify-header">
            <div class="logo">
                <i class="fas fa-gamepad logo-icon"></i>
                <div class="logo-text">GameStuff</div>
            </div>
            <h2>Action Required: Verification Code</h2>
        </div>

        <div class="verify-content">
            @if (session('status'))
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                </div>
            @endif

            <div class="info-box">
                <i class="fas fa-shield-alt"></i>
                <div class="info-box-content">
                    <h4>Verify Account Change</h4>
                    <p>Confirm your request to change your</p>
                    <span class="email-highlight">{{ $changeType }}</span>
                </div>
            </div>

            <div class="info-box">
                <i class="fas fa-envelope"></i>
                <div class="info-box-content">
                    <h4>Check Your Email</h4>
                    <p>We've sent a 6-digit code to your <strong>current email address</strong>:</p>
                    <p class="email-highlight">
                        @php
                            // Mask the email like j***e@g***.com
                            $maskedEmail = preg_replace('/^(.)(.*)(.@.*)$/', '$1*****$3', $email);
                        @endphp
                        {{ $maskedEmail }}
                    </p>
                </div>
            </div>

            <!-- Code submission form -->
            <form method="POST" action="{{ route('account.verify.submit') }}" id="verifyForm" novalidate>
                @csrf
                <div class="input-group">
                    <label for="code">Enter Verification Code (6 Digits)</label>
                    <input id="code" name="code" type="text" maxlength="6" required value="{{ old('code') }}" placeholder="000000">
                    <div class="validation-message" id="code-validation">
                        Please enter the 6-digit verification code
                    </div>
                    @error('code') 
                        <div class="validation-message show">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <button type="submit" class="verification-btn" id="verifyButton">
                    <i class="fas fa-check-circle"></i> Verify & Complete Change
                </button>
            </form>

            <!-- Resend code -->
            <div class="text-center pt-6 border-t border-gray-700">
                <span class="text-sm text-gray-400 mr-2">Still waiting for the code?</span>
                <form method="POST" action="{{ route('account.resend.code') }}" class="inline-block">
                    @csrf
                    <button type="submit" class="resend-btn" id="resendButton">
                        <i class="fas fa-redo"></i> Resend Code
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const verifyForm = document.getElementById('verifyForm');
            const verifyButton = document.getElementById('verifyButton');
            const resendButton = document.getElementById('resendButton');
            const codeInput = document.getElementById('code');
            const codeValidation = document.getElementById('code-validation');
            
            let countdown = 60; // 60 seconds
            const initialText = resendButton.innerHTML;

            // Form validation function
            function validateField(input, validationElement, message) {
                if (!input.validity.valid) {
                    validationElement.textContent = message;
                    validationElement.classList.add('show');
                    input.parentElement.classList.add('shake');
                    setTimeout(() => {
                        input.parentElement.classList.remove('shake');
                    }, 500);
                    return false;
                } else {
                    validationElement.classList.remove('show');
                    return true;
                }
            }

            // Real-time validation for code
            codeInput.addEventListener('blur', function() {
                validateField(this, codeValidation, 'Please enter the 6-digit verification code');
            });

            // Clear validation on input
            codeInput.addEventListener('input', function() {
                if (this.validity.valid) {
                    codeValidation.classList.remove('show');
                }
            });

            // Auto-format code input (numbers only, max 6 digits)
            codeInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\s/g, '').replace(/\D/g, '');
                if (value.length > 6) value = value.substring(0, 6);
                e.target.value = value;

                // Auto-submit when 6 digits are entered
                if (value.length === 6) {
                    verifyForm.requestSubmit();
                }
            });
            
            // Form submission validation
            verifyForm.addEventListener('submit', function(e) {
                if (!validateField(codeInput, codeValidation, 'Please enter the 6-digit verification code')) {
                    e.preventDefault();
                    codeInput.focus();
                    return;
                }
                
                verifyButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
                verifyButton.disabled = true;
            });
            
            // Resend timer function
            function updateResendTimer() {
                if (countdown > 0) {
                    resendButton.disabled = true;
                    resendButton.innerHTML = `<i class="fas fa-clock"></i> Resend in ${countdown}s`;
                    countdown--;
                    setTimeout(updateResendTimer, 1000);
                } else {
                    resendButton.disabled = false;
                    resendButton.innerHTML = initialText;
                }
            }

            // Resend form loading state
            document.querySelector('form[action="{{ route('account.resend.code') }}"]').addEventListener('submit', function(e) {
                resendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
                resendButton.disabled = true;
                
                // Start countdown after successful resend
                setTimeout(() => {
                    countdown = 60;
                    updateResendTimer();
                }, 1000);
                
                // Re-enable after 5 seconds if still disabled (fallback)
                setTimeout(() => {
                    if (resendButton.disabled) {
                        resendButton.innerHTML = initialText;
                        resendButton.disabled = false;
                    }
                }, 5000);
            });
            
            // Input focus effects
            codeInput.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            codeInput.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
            
            // Add some interactive background element movement on mouse move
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

            // Auto-focus on code input
            codeInput.focus();

            // Start the timer only if the status message is present (meaning code was just sent/resent)
            @if (session('status') || !empty($errors->any()))
                // Only start timer if we just attempted to send or if there's an error from the form
                const codeSent = @js(session('status') ?? '');
                if (codeSent.includes('code was sent') || codeSent.includes('verification code')) {
                    updateResendTimer();
                }
            @endif
        });
    </script>
</body>
</html>