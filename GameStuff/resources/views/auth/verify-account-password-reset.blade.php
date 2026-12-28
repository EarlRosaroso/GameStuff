<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login through Email - GameStuff</title>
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

        /* Improved Button Styles */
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

        .back-home-btn {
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

        .back-home-btn:hover {
            background-color: rgba(255, 255, 255, 0.05);
            border-color: var(--primary);
            transform: translateY(-2px);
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

        .error-message ul {
            margin: 5px 0 0 0;
            padding-left: 20px;
        }

        .success-message {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid var(--secondary);
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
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
        }

        /* Loading animation */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .fa-spinner {
            animation: spin 1s linear infinite;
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
        }

        .info-box i {
            font-size: 2rem;
            color: var(--accent);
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

        .form-step {
            margin-bottom: 25px;
        }

        .form-step-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--text-light);
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border);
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
            <h2>Login through Email</h2>
        </div>

        <div class="login-content">
            <!-- Display Success Messages (if any) -->
            @if (session('status'))
                <div class="success-message">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Display Error Messages (if any) -->
            @if (session('error'))
                <div class="error-message">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="error-message">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Step 1: Send Code -->
            <div class="form-step">
                <div class="info-box">
                    <i class="fas fa-key"></i>
                    <div class="info-box-content">
                        <h4>Login Without Password</h4>
                        <p>Enter your email to receive a verification code</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('password.send.code') }}" id="sendCodeForm" novalidate>
                    @csrf
                    <div class="input-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required value="{{ old('email') }}" placeholder="Enter your email">
                        <i class="fas fa-envelope input-icon"></i>
                        <div class="validation-message" id="email-validation">
                            Please enter a valid email address
                        </div>
                    </div>

                    <button type="submit" class="login-btn" id="sendCodeButton">
                        <i class="fas fa-paper-plane"></i> Send Verification Code
                    </button>
                </form>
            </div>

            <!-- Step 2: Verify Code -->
            <div class="form-step">
                <div class="form-step-title">Verify Code</div>
                <form method="POST" action="{{ route('password.verify.code') }}" id="verifyCodeForm" novalidate>
                    @csrf
                    <div class="input-group">
                        <label for="code">Verification Code</label>
                        <input type="text" id="code" name="code" maxlength="6" required placeholder="Enter 6-digit code">
                        <i class="fas fa-shield-alt input-icon"></i>
                        <div class="validation-message" id="code-validation">
                            Please enter the 6-digit verification code
                        </div>
                    </div>

                    <button type="submit" class="login-btn" id="verifyCodeButton">
                        <i class="fas fa-check-circle"></i> Verify & Login
                    </button>
                </form>
            </div>

            <div class="account-options">
                <a href="{{ url('/') }}" style="text-decoration: none;">
                    <button type="button" class="back-home-btn">
                        <i class="fas fa-arrow-left"></i> Back to Homepage
                    </button>
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sendCodeForm = document.getElementById('sendCodeForm');
            const sendCodeButton = document.getElementById('sendCodeButton');
            const verifyCodeForm = document.getElementById('verifyCodeForm');
            const verifyCodeButton = document.getElementById('verifyCodeButton');
            const emailInput = document.getElementById('email');
            const codeInput = document.getElementById('code');
            const emailValidation = document.getElementById('email-validation');
            const codeValidation = document.getElementById('code-validation');
            
            // Form validation functions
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

            // Real-time validation for email
            emailInput.addEventListener('blur', function() {
                validateField(this, emailValidation, 'Please enter a valid email address');
            });

            // Real-time validation for code
            codeInput.addEventListener('blur', function() {
                validateField(this, codeValidation, 'Please enter the 6-digit verification code');
            });

            // Clear validation on input
            emailInput.addEventListener('input', function() {
                if (this.validity.valid) {
                    emailValidation.classList.remove('show');
                }
            });

            codeInput.addEventListener('input', function() {
                if (this.validity.valid) {
                    codeValidation.classList.remove('show');
                }
            });

            // Form submission validation for send code
            sendCodeForm.addEventListener('submit', function(e) {
                if (!validateField(emailInput, emailValidation, 'Please enter a valid email address')) {
                    e.preventDefault();
                    emailInput.focus();
                    return;
                }
                
                sendCodeButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending Code...';
                sendCodeButton.disabled = true;
            });
            
            // Form submission validation for verify code
            verifyCodeForm.addEventListener('submit', function(e) {
                if (!validateField(codeInput, codeValidation, 'Please enter the 6-digit verification code')) {
                    e.preventDefault();
                    codeInput.focus();
                    return;
                }
                
                verifyCodeButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
                verifyCodeButton.disabled = true;
            });
            
            // Input focus effects
            const inputs = document.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                });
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

            // Auto-focus on code input if email was already submitted
            if (codeInput && document.getElementById('email').value) {
                codeInput.focus();
            }

            // Auto-advance to next input field for code
            if (codeInput) {
                codeInput.addEventListener('input', function() {
                    if (this.value.length === 6) {
                        verifyCodeForm.requestSubmit();
                    }
                });
            }
        });
    </script>
</body>
</html>