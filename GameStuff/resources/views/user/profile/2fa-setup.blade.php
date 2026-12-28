<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Setup Two-Factor Authentication - GameStuff</title>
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

        /* Container */
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            animation: fadeIn 0.4s ease;
            position: relative;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Profile Header */
        .profile-header {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            margin-bottom: 30px;
            padding: 30px;
            box-shadow: var(--shadow-lg);
            position: relative;
        }

        .header-content {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .back-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .profile-header h1 {
            font-family: 'Torus', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text);
            text-align: center;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, var(--text) 0%, var(--text-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Alerts */
        .alert {
            padding: 16px 20px;
            border-radius: var(--radius);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: #28a745;
        }

        .alert-danger {
            background: rgba(217, 83, 79, 0.1);
            border: 1px solid rgba(217, 83, 79, 0.3);
            color: var(--danger);
        }

        .alert-info {
            background: rgba(92, 68, 169, 0.1);
            border: 1px solid rgba(92, 68, 169, 0.3);
            color: var(--accent);
        }

        /* Profile Sections */
        .profile-section {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .section-header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }

        .section-header h2 {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.3px;
        }

        /* Settings */
        .settings-content {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }

        /* Forms */
        .settings-form {
            width: 100%;
        }

        .form-section {
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--border);
        }

        .form-section h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-light);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-light);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 1rem;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .readonly-input {
            background: var(--dark-bg) !important;
            color: var(--text-muted) !important;
            cursor: not-allowed;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .btn.primary {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .btn.primary:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .btn.secondary {
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .btn.secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .btn.danger {
            background: var(--danger);
            color: white;
            box-shadow: 0 4px 12px rgba(217, 83, 79, 0.3);
        }

        .btn.danger:hover {
            background: #c9302c;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(217, 83, 79, 0.4);
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 32px;
        }

        /* Two-Factor Authentication */
        .two-factor-auth {
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
        }

        .tfa-status {
            margin-bottom: 20px;
        }

        .status-indicator {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .tfa-description {
            color: var(--text);
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .recovery-codes-section {
            margin: 24px 0;
        }

        .recovery-codes {
            margin-top: 16px;
            padding: 20px;
            background: var(--dark-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
        }

        .recovery-codes h4 {
            margin-bottom: 12px;
            color: var(--text-light);
        }

        .warning-text {
            color: var(--warning);
            font-size: 0.9rem;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .codes-list {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 16px;
        }

        .codes-list code {
            background: var(--card-bg);
            padding: 8px 12px;
            border-radius: var(--radius-sm);
            font-family: monospace;
            font-size: 0.9rem;
            border: 1px solid var(--border);
        }

        .disable-2fa-form {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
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

        /* 2FA Setup Specific Styles */
        .setup-steps {
            margin-top: 30px;
        }

        .step {
            display: none;
            animation: fadeIn 0.4s ease;
        }

        .step.active {
            display: block;
        }

        .progress-steps {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 40px;
        }

        .progress-step {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--card-bg-light);
            border: 2px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: var(--text-muted);
            position: relative;
            transition: var(--transition);
        }

        .progress-step.active {
            background: var(--accent);
            border-color: var(--accent);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .progress-step.completed {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        .progress-step::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 100%;
            width: 20px;
            height: 2px;
            background: var(--border);
            transform: translateY(-50%);
        }

        .progress-step:last-child::after {
            display: none;
        }

        .progress-step.completed::after {
            background: var(--success);
        }

        .security-features {
            margin: 2rem 0;
        }
        
        .feature {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--card-bg);
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            margin-bottom: 1rem;
        }
        
        .feature-icon {
            font-size: 1.5rem;
            color: var(--primary);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(196, 43, 72, 0.1);
            border-radius: 50%;
        }
        
        .feature h4 {
            margin: 0 0 0.25rem 0;
            color: var(--text-light);
        }
        
        .feature p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .code-actions {
            margin: 1rem 0;
        }
        
        #resend-link {
            color: var(--primary);
            text-decoration: none;
        }
        
        #resend-link:hover {
            text-decoration: underline;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(196, 43, 72, 0.2);
        }

        .verification-code {
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 0.5rem;
            text-align: center;
            padding: 12px 20px;
            text-transform: uppercase;
        }

        .error-message {
            color: #e74c3c;
            background: rgba(231, 76, 60, 0.1);
            padding: 8px 12px;
            border-radius: var(--radius-sm);
            margin-top: 8px;
            border: 1px solid rgba(231, 76, 60, 0.2);
        }

        .error-message i {
            margin-right: 8px;
        }

        /* Loading state for buttons */
        .btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .fa-spinner {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .profile-content {
                grid-template-columns: 1fr;
                gap: 30px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }
            
            .profile-header {
                padding: 20px;
            }
            
            .profile-header h1 {
                font-size: 2rem;
            }
            
            .profile-section {
                padding: 20px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .codes-list {
                grid-template-columns: 1fr;
            }

            .progress-steps {
                gap: 10px;
            }

            .progress-step {
                width: 40px;
                height: 40px;
                font-size: 0.9rem;
            }

            .progress-step::after {
                width: 10px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .profile-container {
                padding: 0;
            }
            
            .profile-header h1 {
                font-size: 1.6rem;
            }
            
            .section-header h2 {
                font-size: 1.4rem;
            }

            .progress-steps {
                gap: 5px;
            }

            .progress-step {
                width: 35px;
                height: 35px;
                font-size: 0.8rem;
            }

            .progress-step::after {
                width: 5px;
            }
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        ::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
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

    <x-left-navigation />
    <!-- Main container -->
    <div class="profile-container">
        <!-- Header Section -->
        <x-header />

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="header-content">

                <h1>Setup Two-Factor Authentication</h1>
                <p style="text-align: center; color: var(--text-muted); margin-top: 0.5rem;">
                    Secure your account with email-based verification
                </p>
            </div>
        </div>

        <!-- Success / Error Feedback -->
        @if (session('status'))
            <div class="alert alert-success" id="success-alert">
                <i class="fas fa-check-circle"></i>
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="profile-section">
            <div class="settings-content">
                <div class="form-section">
                    <!-- Progress Steps -->
                    <div class="progress-steps">
                        <div class="progress-step active" id="progress-step-1">1</div>
                        <div class="progress-step" id="progress-step-2">2</div>
                        <div class="progress-step" id="progress-step-3">3</div>
                    </div>

                    <div class="setup-steps">
                        <!-- Step 1: Introduction -->
                        <div class="step active" id="step-1">
                            <h3><i class="fas fa-shield-alt"></i> Email-Based Two-Factor Authentication</h3>
                            <p>Protect your GameStuff account by enabling two-factor authentication. When enabled, you'll receive a verification code via email whenever you sign in.</p>
                            
                            <div class="security-features">
                                <div class="feature">
                                    <i class="fas fa-envelope feature-icon"></i>
                                    <div>
                                        <h4>Email Verification</h4>
                                        <p>Receive one-time codes sent directly to your email</p>
                                    </div>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-clock feature-icon"></i>
                                    <div>
                                        <h4>10-Minute Expiry</h4>
                                        <p>Codes expire quickly for enhanced security</p>
                                    </div>
                                </div>
                                <div class="feature">
                                    <i class="fas fa-key feature-icon"></i>
                                    <div>
                                        <h4>Recovery Codes</h4>
                                        <p>Backup codes in case you can't access your email</p>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="button" class="btn primary" onclick="showStep(2)">
                                    Get Started <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Step 2: Enter Email -->
                        <div class="step" id="step-2">
                            <h3><i class="fas fa-envelope"></i> Enter Your Email</h3>
                            <p>We'll send a verification code to this email address for two-factor authentication:</p>
                            
                            <form id="email-form">
                                @csrf
                                <div class="form-group">
                                    <label for="email">Email Address</label>
                                    <input type="email" 
                                           id="email" 
                                           name="email"
                                           value="{{ auth()->user()->email }}"
                                           required
                                           class="form-control"
                                           placeholder="Enter your email address">
                                    <small style="color: var(--text-muted);">We'll send a 6-digit verification code to this address</small>
                                </div>

                                <div class="form-actions">
                                    <button type="button" class="btn secondary" onclick="showStep(1)">
                                        <i class="fas fa-arrow-left"></i> Back
                                    </button>
                                    <button type="button" class="btn primary" onclick="sendVerificationCode()" id="send-code-btn">
                                        <i class="fas fa-paper-plane"></i> Send Verification Code
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Step 3: Verify Code -->
                        <div class="step" id="step-3">
                            <h3><i class="fas fa-check-circle"></i> Verify Your Email</h3>
                            <p>We've sent a 6-digit verification code to <strong id="target-email"></strong>. Enter the code below:</p>
                            
                            <form method="POST" action="{{ route('two-factor.enable') }}" id="enable-2fa-form">
                                @csrf
                                <div class="form-group">
                                    <label for="verification-code">Verification Code</label>
                                    <input type="text" 
                                           name="code" 
                                           placeholder="000000" 
                                           maxlength="6" 
                                           pattern="[0-9]{6}"
                                           required
                                           autocomplete="off"
                                           class="verification-code"
                                           id="verification-code">
                                    <div class="error-message" id="code-error" style="display: none;">
                                        <i class="fas fa-exclamation-circle"></i> <span id="error-text"></span>
                                    </div>
                                </div>

                                <div class="code-actions">
                                    <p style="color: var(--text-muted);">
                                        Didn't receive the code? 
                                        <a href="javascript:void(0);" onclick="resendVerificationCode()" id="resend-link">
                                            Resend code
                                        </a>
                                        <span id="countdown" style="display: none;"> (Wait <span id="countdown-time">60</span>s)</span>
                                    </p>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="button" class="btn secondary" onclick="showStep(2)">
                                        <i class="fas fa-arrow-left"></i> Back
                                    </button>
                                    <button type="submit" class="btn primary" id="verify-btn">
                                        <i class="fas fa-check"></i> Verify & Enable 2FA
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentEmail = '';
        let canResend = true;

        // Step Navigation
        function showStep(stepNumber) {
            // Hide all steps
            document.querySelectorAll('.setup-steps .step').forEach(step => {
                step.classList.remove('active');
            });
            
            // Show selected step
            const targetStep = document.getElementById(`step-${stepNumber}`);
            if (targetStep) {
                targetStep.classList.add('active');
            }
            
            // Update progress steps
            document.querySelectorAll('.progress-step').forEach((step, index) => {
                step.classList.remove('active', 'completed');
                if (index + 1 < stepNumber) {
                    step.classList.add('completed');
                } else if (index + 1 === stepNumber) {
                    step.classList.add('active');
                }
            });
            
            // Focus on verification code input when showing step 3
            if (stepNumber === 3) {
                setTimeout(() => {
                    const codeInput = document.getElementById('verification-code');
                    if (codeInput) {
                        codeInput.focus();
                    }
                }, 300);
            }
        }

        // Send verification code - UPDATED with FormData
        function sendVerificationCode() {
            const email = document.getElementById('email').value;
            const button = document.getElementById('send-code-btn');
            
            if (!email) {
                alert('Please enter your email address');
                return;
            }

            // Show loading state
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            button.disabled = true;

            // Use FormData instead of JSON for better compatibility
            const formData = new FormData();
            formData.append('email', email);
            formData.append('_token', '{{ csrf_token() }}');

            fetch('{{ route("two-factor.send-code") }}', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    // Get more detailed error information
                    return response.text().then(text => {
                        let errorMessage = `HTTP ${response.status}`;
                        try {
                            const errorData = JSON.parse(text);
                            errorMessage = errorData.message || errorMessage;
                        } catch (e) {
                            errorMessage = text || errorMessage;
                        }
                        throw new Error(errorMessage);
                    });
                }
                return response.json();
            })
            .then(data => {
                console.log('Success response:', data);
                if (data.success) {
                    // Use the actual email (unmasked) from the response
                    currentEmail = data.email || email;
                    document.getElementById('target-email').textContent = currentEmail;
                    showStep(3);
                    startCountdown();
                } else {
                    alert(data.message || 'Failed to send verification code');
                }
            })
            .catch(error => {
                console.error('Full error:', error);
                alert('Failed to send verification code: ' + error.message);
            })
            .finally(() => {
                button.innerHTML = '<i class="fas fa-paper-plane"></i> Send Verification Code';
                button.disabled = false;
            });
        }

        // Resend verification code - UPDATED with FormData
        function resendVerificationCode() {
            if (!canResend) return;

            const resendLink = document.getElementById('resend-link');
            resendLink.style.pointerEvents = 'none';
            resendLink.style.opacity = '0.6';

            // Use FormData for consistency
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');

            fetch('{{ route("two-factor.resend-code") }}', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        let errorMessage = `HTTP ${response.status}`;
                        try {
                            const errorData = JSON.parse(text);
                            errorMessage = errorData.message || errorMessage;
                        } catch (e) {
                            errorMessage = text || errorMessage;
                        }
                        throw new Error(errorMessage);
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('New verification code sent!');
                    startCountdown();
                } else {
                    alert(data.message || 'Failed to resend code');
                }
            })
            .catch(error => {
                console.error('Resend error:', error);
                alert('Failed to resend code: ' + error.message);
            });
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
            
            const timer = setInterval(() => {
                timeLeft--;
                countdownTime.textContent = timeLeft;
                
                if (timeLeft <= 0) {
                    clearInterval(timer);
                    countdown.style.display = 'none';
                    resendLink.style.pointerEvents = 'auto';
                    resendLink.style.opacity = '1';
                    canResend = true;
                }
            }, 1000);
        }

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const codeInput = document.getElementById('verification-code');
            const codeError = document.getElementById('code-error');
            const errorText = document.getElementById('error-text');
            const form = document.getElementById('enable-2fa-form');
            
            if (codeInput) {
                codeInput.addEventListener('input', function(e) {
                    // Remove non-numeric characters
                    this.value = this.value.replace(/[^0-9]/g, '');
                    
                    // Hide error when user starts typing
                    if (codeError) {
                        codeError.style.display = 'none';
                    }
                });
            }

            // Handle form submission
            if (form) {
                form.addEventListener('submit', function(e) {
                    const code = document.getElementById('verification-code').value;
                    if (!code || code.length !== 6) {
                        e.preventDefault();
                        codeError.style.display = 'block';
                        errorText.textContent = 'Please enter a valid 6-digit code';
                    }
                });
            }
            
            // Auto-hide success alerts
            const successAlert = document.getElementById('success-alert');
            if (successAlert) {
                setTimeout(() => {
                    successAlert.style.transition = 'opacity 0.5s ease';
                    successAlert.style.opacity = '0';
                    setTimeout(() => successAlert.remove(), 500);
                }, 5000);
            }
            
            // Initialize first step
            showStep(1);
        });

        // Auto-format email input
        document.getElementById('email')?.addEventListener('blur', function() {
            this.value = this.value.trim().toLowerCase();
        });

        // Auto-tab between code digits (if you want to implement 6 separate inputs later)
        function autoTab(current, nextFieldId) {
            if (current.value.length >= current.maxLength) {
                document.getElementById(nextFieldId)?.focus();
            }
        }
    </script>
</body>
</html>