<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - GameStuff</title>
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

        .register-container {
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

        .register-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 30px 20px;
            text-align: center;
            position: relative;
        }

        .register-header::before {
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

        .register-header h2 {
            color: white;
            font-size: 22px;
            font-weight: 600;
            margin: 0;
            position: relative;
        }

        .register-content {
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

        /* Password Strength Indicator */
        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: var(--border);
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0%;
            transition: var(--transition);
            border-radius: 2px;
        }

        .strength-weak {
            width: 25%;
            background: var(--danger);
        }

        .strength-fair {
            width: 50%;
            background: var(--warning);
        }

        .strength-good {
            width: 75%;
            background: #ffa500;
        }

        .strength-strong {
            width: 100%;
            background: var(--success);
        }

        .strength-text {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
            text-align: right;
        }

        /* Improved Register Button Styles */
        .register-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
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
            box-shadow: 0 4px 12px rgba(196, 43, 72, 0.3);
            position: relative;
            overflow: hidden;
        }

        .register-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .register-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(196, 43, 72, 0.4);
            background: linear-gradient(135deg, var(--primary) 0%, #c12a45 50%, var(--primary-dark) 100%);
        }

        .register-btn:hover::before {
            left: 100%;
        }

        .register-btn:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(196, 43, 72, 0.4);
        }

        .register-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 8px rgba(196, 43, 72, 0.2);
        }

        .register-btn:disabled:hover {
            transform: none;
            box-shadow: 0 2px 8px rgba(196, 43, 72, 0.2);
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }

        .auth-options {
            text-align: center;
            margin-top: 25px;
        }

        .auth-options p {
            margin-bottom: 15px;
            color: var(--text-light);
        }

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
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
            position: relative;
            overflow: hidden;
            text-decoration: none;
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
            text-decoration: none;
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
            border-left: 4px solid var(--success);
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
        }

        /* TOS Modal Styles */
        .tos-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease;
        }

        .tos-box {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-lg);
        }

        .tos-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: var(--radius) var(--radius) 0 0;
        }

        .tos-title {
            color: white;
            font-size: 1.4rem;
            font-weight: 600;
            margin: 0;
        }

        .close-tos-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .close-tos-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .tos-content {
            padding: 20px;
            overflow-y: auto;
            flex: 1;
            max-height: 400px;
        }

        .tos-content h4 {
            color: var(--primary);
            margin: 20px 0 10px 0;
            font-size: 1.1rem;
        }

        .tos-content h4:first-child {
            margin-top: 0;
        }

        .tos-content p {
            color: var(--text-light);
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .tos-content ul {
            color: var(--text-light);
            padding-left: 20px;
            margin-bottom: 15px;
        }

        .tos-content li {
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .scroll-prompt {
            text-align: center;
            font-style: italic;
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-top: 20px;
            padding: 10px;
            background: rgba(196, 43, 72, 0.1);
            border-radius: var(--radius-sm);
        }

        .tos-footer {
            padding: 20px;
            border-top: 1px solid var(--border);
            background: var(--card-bg-light);
            border-radius: 0 0 var(--radius) var(--radius);
        }

        .agree-btn {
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
            position: relative;
            overflow: hidden;
        }

        .agree-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .agree-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
            background: linear-gradient(135deg, var(--success) 0%, #1e7e34 50%, #218838 100%);
        }

        .agree-btn:hover::before {
            left: 100%;
        }

        .agree-btn:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }

        .agree-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);
        }

        /* Animation for form elements */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .register-content > * {
            animation: fadeIn 0.5s ease forwards;
            opacity: 0;
        }

        .register-content > *:nth-child(1) { animation-delay: 0.1s; }
        .register-content > *:nth-child(2) { animation-delay: 0.2s; }
        .register-content > *:nth-child(3) { animation-delay: 0.3s; }
        .register-content > *:nth-child(4) { animation-delay: 0.4s; }
        .register-content > *:nth-child(5) { animation-delay: 0.5s; }
        .register-content > *:nth-child(6) { animation-delay: 0.6s; }

        /* Responsive Design */
        @media (max-width: 480px) {
            .register-container {
                max-width: 100%;
            }
            
            .register-content {
                padding: 20px;
            }
            
            .register-header {
                padding: 20px;
            }
            
            .logo-text {
                font-size: 24px;
            }
            
            .register-header h2 {
                font-size: 20px;
            }

            .tos-box {
                width: 95%;
                max-height: 85vh;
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

    <div class="register-container">
        <div class="register-header">
            <div class="logo">
                <i class="fas fa-gamepad logo-icon"></i>
                <div class="logo-text">GameStuff</div>
            </div>
            <h2>Join Our Community</h2>
        </div>

        <div class="register-content">
            <!-- Display Error Messages -->
            @if ($errors->any())
                <div class="error-message">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Display Success Messages -->
            @if (session('status'))
                <div class="success-message">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Registration Form -->
            <div id="form-fields">
                <div class="input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required value="{{ old('username') }}" placeholder="Choose your username">
                    <i class="fas fa-user input-icon"></i>
                    <div class="validation-message" id="username-validation">
                        Please enter a username
                    </div>
                </div>

                <div class="input-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required value="{{ old('email') }}" placeholder="Enter your email">
                    <i class="fas fa-envelope input-icon"></i>
                    <div class="validation-message" id="email-validation">
                        Please enter a valid email address
                    </div>
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Create a strong password">
                    <i class="fas fa-lock input-icon" id="passwordToggle"></i>
                    <div class="validation-message" id="password-validation">
                        Please enter a password
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="strength-text" id="strengthText">Password strength</div>
                </div>

                <div class="input-group">
                    <label for="password_confirmation">Confirm Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="Confirm your password">
                    <i class="fas fa-lock input-icon" id="passwordConfirmToggle"></i>
                    <div class="validation-message" id="password-confirmation-validation">
                        Please confirm your password
                    </div>
                </div>

                <button type="button" class="register-btn" id="registerButton" onclick="validateForm()">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>

                <div class="auth-options">
                    <p>Already have an account?</p>
                    <a href="{{ route('login') }}" class="login-btn">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </a>

                    <a href="{{ url('/') }}" class="back-home-btn">
                        <i class="fas fa-arrow-left"></i> Back to Homepage
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- TOS Modal -->
    <div class="tos-modal" id="tos-modal">
        <div class="tos-box">
            <div class="tos-header">
                <h3 class="tos-title">Terms of Service</h3>
                <button class="close-tos-btn" onclick="closeTOSModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="tos-content" id="tos-content">
                <h4>1. Acceptance of Terms</h4>
                <p>By creating an account on GameStuff, you agree to comply with and be legally bound by these Terms of Service.</p>

                <h4>2. User Conduct</h4>
                <p>You are responsible for any content you upload, trade, or share on our platform. We expect all users to maintain a respectful and lawful environment.</p>
                <ul>
                    <li>Do not post offensive, harassing, or discriminatory content</li>
                    <li>Do not engage in fraudulent activities or scams</li>
                    <li>Respect intellectual property and copyright laws</li>
                    <li>Do not attempt to manipulate the marketplace</li>
                </ul>

                <h4>3. Account Security</h4>
                <p>You are responsible for maintaining the confidentiality of your login credentials and for all activities that occur under your account.</p>

                <h4>4. Virtual Items & Trading</h4>
                <p>GameStuff facilitates the trading of virtual items. We are not responsible for:</p>
                <ul>
                    <li>Changes to game mechanics that affect item values</li>
                    <li>Item duplication or removal by game developers</li>
                    <li>Market fluctuations in item prices</li>
                </ul>

                <h4>5. GSCoins & Transactions</h4>
                <p>GSCoins are our platform's virtual currency. All transactions are final, and refunds are only issued in exceptional circumstances.</p>

                <h4>6. Privacy & Data</h4>
                <p>We collect and process data as outlined in our Privacy Policy. We never share your personal information with third parties without your consent.</p>

                <h4>7. Steam Integration</h4>
                <p>By linking your Steam account, you authorize us to access your public Steam inventory and profile information for trading purposes.</p>

                <h4>8. Modifications</h4>
                <p>We may update these terms periodically. Continued use of GameStuff after changes constitutes acceptance of the new terms.</p>

                <h4>9. Termination</h4>
                <p>Accounts violating these terms may be suspended or permanently removed at our discretion.</p>

                <h4>10. Limitation of Liability</h4>
                <p>GameStuff is provided "as is" without warranties. We are not liable for indirect damages resulting from platform use.</p>

                <h4>11. Contact Information</h4>
                <p>For questions about these terms, contact us at support@gamestuff.app</p>

                <p class="scroll-prompt">Please read through all terms and scroll to the bottom to continue</p>
            </div>

            <div class="tos-footer">
                <form id="final-register-form" method="POST" action="{{ route('register') }}">
                    @csrf
                    <input type="hidden" id="final-username" name="username">
                    <input type="hidden" id="final-email" name="email">
                    <input type="hidden" id="final-password" name="password">
                    <input type="hidden" id="final-password_confirmation" name="password_confirmation">

                    <button type="submit" class="agree-btn" id="agree-btn">
                        <i class="fas fa-check"></i> I Agree & Create Account
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const passwordToggle = document.getElementById('passwordToggle');
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            const usernameInput = document.getElementById('username');
            const emailInput = document.getElementById('email');
            const passwordConfirmInput = document.getElementById('password_confirmation');
            const passwordConfirmToggle = document.getElementById('passwordConfirmToggle');
            const usernameValidation = document.getElementById('username-validation');
            const emailValidation = document.getElementById('email-validation');
            const passwordValidation = document.getElementById('password-validation');
            const passwordConfirmValidation = document.getElementById('password-confirmation-validation');
            
            // Password visibility toggle
            passwordToggle.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    passwordToggle.classList.remove('fa-lock');
                    passwordToggle.classList.add('fa-unlock');
                } else {
                    passwordInput.type = 'password';
                    passwordToggle.classList.remove('fa-unlock');
                    passwordToggle.classList.add('fa-lock');
                }
            });

            // Password confirmation visibility toggle
            passwordConfirmToggle.addEventListener('click', function() {
                if (passwordConfirmInput.type === 'password') {
                    passwordConfirmInput.type = 'text';
                    passwordConfirmToggle.classList.remove('fa-lock');
                    passwordConfirmToggle.classList.add('fa-unlock');
                } else {
                    passwordConfirmInput.type = 'password';
                    passwordConfirmToggle.classList.remove('fa-unlock');
                    passwordConfirmToggle.classList.add('fa-lock');
                }
            });

            // Password strength indicator
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                let text = 'Password strength';
                
                if (password.length >= 8) strength += 25;
                if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
                if (password.match(/\d/)) strength += 25;
                if (password.match(/[^a-zA-Z\d]/)) strength += 25;
                
                strengthBar.className = 'strength-bar';
                if (strength <= 25) {
                    strengthBar.classList.add('strength-weak');
                    text = 'Weak password';
                } else if (strength <= 50) {
                    strengthBar.classList.add('strength-fair');
                    text = 'Fair password';
                } else if (strength <= 75) {
                    strengthBar.classList.add('strength-good');
                    text = 'Good password';
                } else {
                    strengthBar.classList.add('strength-strong');
                    text = 'Strong password';
                }
                
                strengthText.textContent = text;
            });
            
            // Add interactive background element movement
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

            // Real-time validation
            usernameInput.addEventListener('blur', function() {
                validateField(this, usernameValidation, 'Please enter a username');
            });

            emailInput.addEventListener('blur', function() {
                validateField(this, emailValidation, 'Please enter a valid email address');
            });

            passwordInput.addEventListener('blur', function() {
                validateField(this, passwordValidation, 'Please enter a password');
            });

            passwordConfirmInput.addEventListener('blur', function() {
                if (this.value !== passwordInput.value) {
                    passwordConfirmValidation.textContent = 'Passwords do not match';
                    passwordConfirmValidation.classList.add('show');
                    this.parentElement.classList.add('shake');
                    setTimeout(() => {
                        this.parentElement.classList.remove('shake');
                    }, 500);
                } else {
                    passwordConfirmValidation.classList.remove('show');
                }
            });

            // Clear validation on input
            usernameInput.addEventListener('input', function() {
                if (this.validity.valid) {
                    usernameValidation.classList.remove('show');
                }
            });

            emailInput.addEventListener('input', function() {
                if (this.validity.valid) {
                    emailValidation.classList.remove('show');
                }
            });

            passwordInput.addEventListener('input', function() {
                if (this.validity.valid) {
                    passwordValidation.classList.remove('show');
                }
                
                // Update password confirmation validation
                if (passwordConfirmInput.value && passwordConfirmInput.value !== this.value) {
                    passwordConfirmValidation.textContent = 'Passwords do not match';
                    passwordConfirmValidation.classList.add('show');
                } else if (passwordConfirmInput.value) {
                    passwordConfirmValidation.classList.remove('show');
                }
            });

            passwordConfirmInput.addEventListener('input', function() {
                if (this.value === passwordInput.value) {
                    passwordConfirmValidation.classList.remove('show');
                }
            });
        });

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

        function validateForm() {
            const username = document.getElementById('username');
            const email = document.getElementById('email');
            const password = document.getElementById('password');
            const passwordConfirm = document.getElementById('password_confirmation');
            const usernameValidation = document.getElementById('username-validation');
            const emailValidation = document.getElementById('email-validation');
            const passwordValidation = document.getElementById('password-validation');
            const passwordConfirmValidation = document.getElementById('password-confirmation-validation');
            
            let isValid = true;
            
            // Validate username
            if (!validateField(username, usernameValidation, 'Please enter a username')) {
                isValid = false;
            }
            
            // Validate email
            if (!validateField(email, emailValidation, 'Please enter a valid email address')) {
                isValid = false;
            }
            
            // Validate password
            if (!validateField(password, passwordValidation, 'Please enter a password')) {
                isValid = false;
            }
            
            // Validate password confirmation
            if (password.value !== passwordConfirm.value) {
                passwordConfirmValidation.textContent = 'Passwords do not match';
                passwordConfirmValidation.classList.add('show');
                passwordConfirm.parentElement.classList.add('shake');
                setTimeout(() => {
                    passwordConfirm.parentElement.classList.remove('shake');
                }, 500);
                isValid = false;
            } else if (!passwordConfirm.value) {
                passwordConfirmValidation.textContent = 'Please confirm your password';
                passwordConfirmValidation.classList.add('show');
                passwordConfirm.parentElement.classList.add('shake');
                setTimeout(() => {
                    passwordConfirm.parentElement.classList.remove('shake');
                }, 500);
                isValid = false;
            } else {
                passwordConfirmValidation.classList.remove('show');
            }
            
            if (isValid) {
                openTOSModal();
            } else {
                // Focus on first invalid field
                if (!username.validity.valid) {
                    username.focus();
                } else if (!email.validity.valid) {
                    email.focus();
                } else if (!password.validity.valid) {
                    password.focus();
                } else if (!passwordConfirm.validity.valid || password.value !== passwordConfirm.value) {
                    passwordConfirm.focus();
                }
            }
        }

        function openTOSModal() {
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirmation').value;

            // Store form data
            document.getElementById('final-username').value = username;
            document.getElementById('final-email').value = email;
            document.getElementById('final-password').value = password;
            document.getElementById('final-password_confirmation').value = passwordConfirm;

            // Show modal
            document.getElementById('tos-modal').style.display = 'block';
            document.body.style.overflow = 'hidden';

            // Reset scroll and hide agree button
            setTimeout(() => {
                const tosContent = document.getElementById('tos-content');
                tosContent.scrollTop = 0;
                document.getElementById('agree-btn').style.display = 'none';
            }, 10);
        }

        function closeTOSModal() {
            document.getElementById('tos-modal').style.display = 'none';
            document.body.style.overflow = 'auto';
            
            const tosContent = document.getElementById('tos-content');
            tosContent.scrollTop = 0;
            document.getElementById('agree-btn').style.display = 'none';
        }

        // TOS scroll detection
        const tosContent = document.getElementById('tos-content');
        const agreeBtn = document.getElementById('agree-btn');

        tosContent.addEventListener('scroll', () => {
            const scrolledToBottom = tosContent.scrollTop + tosContent.clientHeight >= tosContent.scrollHeight - 10;
            if (scrolledToBottom) {
                agreeBtn.style.display = 'flex';
                
                // Add confirmation animation
                agreeBtn.style.animation = 'fadeIn 0.5s ease';
            }
        });

        // Form submission loading state
        document.getElementById('final-register-form').addEventListener('submit', function() {
            const agreeBtn = document.getElementById('agree-btn');
            agreeBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
            agreeBtn.disabled = true;
        });
    </script>
</body>
</html>