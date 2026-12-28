<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Request Cashout - GameStuff</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            /* Gaming Marketplace Color Palette - EXACT FROM REPORT PAGE */
            --primary: #c42b48;
            --primary-dark: #a82439;
            --primary-light: rgba(196, 43, 72, 0.1);
            --accent: #5c44a9;
            --accent-dark: #4a3690;
            --accent-light: rgba(92, 68, 169, 0.1);
            --danger: #d9534f;
            --warning: #ffc107;
            --success: #28a745;
            
            /* Dark Theme Colors - EXACT FROM REPORT PAGE */
            --dark-bg: #19171b;
            --dark-bg-light: #211e24;
            --card-bg: #2a2730;
            --card-bg-light: #332e3c;
            --border: #3d3845;
            
            /* Text Colors - EXACT FROM REPORT PAGE */
            --text: #ffffff;
            --text-light: #e8e8eb;
            --text-muted: #a8a8b3;
            
            /* Design System - EXACT FROM REPORT PAGE */
            --radius: 12px;
            --radius-sm: 8px;
            --radius-lg: 16px;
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

        /* Animated background elements - EXACT FROM REPORT PAGE */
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

        /* Container - EXACT FROM REPORT PAGE */
        .container {
            max-width: 1300px;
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

        /* Header Section - EXACT FROM REPORT PAGE */
        .main-header {
            margin-bottom: 30px;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header-titles {
            flex: 1;
            text-align: center;
        }

        .header-titles h1 {
            font-family: 'Torus', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, var(--text) 0%, var(--text-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .nav-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .nav-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .nav-btn.primary {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .nav-btn.primary:hover {
            background: linear-gradient(135deg, var(--accent) 0%, #5a3fa8 50%, var(--accent-dark) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .header-subtitle {
            text-align: center;
            margin-top: 15px;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin: 5px 0;
        }

        /* Main Content - EXACT FROM REPORT PAGE */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 40px;
            align-items: center; /* Center the form container */
        }

        /* Cashout Container - Made narrower like report page */
        .cashout-container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            max-width: 600px; /* Narrower form container */
            width: 100%; /* Full width up to max-width */
        }

        .cashout-container::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0;
            transition: var(--transition);
        }

        .cashout-container:hover::before {
            opacity: 1;
        }

        /* Form Styles - EXACT FROM REPORT PAGE */
        .cashout-form {
            width: 100%; /* Full width of the container */
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group select,
        .form-group input[type="text"] {
            width: 100%;
            padding: 14px 16px;
            background: var(--dark-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-size: 0.95rem;
            transition: var(--transition);
            font-family: inherit;
        }

        .form-group select:focus,
        .form-group input[type="text"]:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        /* Checkbox Group - UPDATED WITH REPORT PAGE STYLE */
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 20px;
        }

        .checkbox-group input[type="checkbox"] {
            margin-top: 3px;
            accent-color: var(--primary);
        }

        .checkbox-group label {
            font-size: 0.9rem;
            color: var(--text-light);
            line-height: 1.4;
            margin: 0;
        }

        /* Form Actions - EXACT FROM REPORT PAGE */
        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .form-actions .btn {
            flex: 1;
            justify-content: center;
            padding: 14px 20px;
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

        .submit-btn {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .submit-btn:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--accent) 0%, #5a3fa8 50%, var(--accent-dark) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .reset-btn {
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .reset-btn:hover {
            background: var(--card-bg);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* Alert Styles - EXACT FROM REPORT PAGE */
        .alert {
            padding: 16px 20px;
            border-radius: var(--radius);
            margin-bottom: 25px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            border-left: 4px solid;
            box-shadow: var(--shadow);
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            color: var(--text-light);
            border-color: var(--success);
        }

        .alert-error {
            background: rgba(217, 83, 79, 0.1);
            color: var(--text-light);
            border-color: var(--danger);
        }

        .alert-warning {
            background: rgba(255, 193, 7, 0.1);
            color: var(--text-light);
            border-color: var(--warning);
        }

        .alert i {
            margin-top: 2px;
            font-size: 1.1rem;
        }

        .alert ul {
            margin: 8px 0 0 0;
            padding-left: 20px;
        }

        .alert li {
            margin-bottom: 4px;
        }

        /* Success Modal - EXACT FROM REPORT PAGE */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.9);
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
            border-radius: var(--radius-lg);
            padding: 40px;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: var(--shadow-lg);
        }

        .success-modal {
            text-align: center;
            max-width: 400px;
        }

        .modal-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .success-modal .modal-icon {
            color: var(--success);
        }

        .modal-content h3 {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
        }

        .modal-content p {
            color: var(--text-light);
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .modal-content .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 24px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.95rem;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .modal-content .btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        /* Custom font for Torus - EXACT FROM REPORT PAGE */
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

        /* Responsive Design - EXACT FROM REPORT PAGE */
        @media (max-width: 768px) {
            body {
                padding: 16px;
            }

            .header-titles h1 {
                font-size: 2rem;
            }

            .cashout-container {
                padding: 20px;
                max-width: 500px; /* Slightly narrower on tablets */
            }

            .form-actions {
                flex-direction: column;
            }

            .header-actions {
                flex-direction: column;
                width: 100%;
            }

            .header-actions .nav-btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .container {
                padding: 0;
            }

            .header-titles h1 {
                font-size: 1.6rem;
            }

            .cashout-container {
                padding: 16px;
                max-width: 100%; /* Full width on mobile */
            }

            .modal-content {
                padding: 24px;
            }
        }

        /* Scrollbar Styling - EXACT FROM REPORT PAGE */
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

        /* Utility Classes - EXACT FROM REPORT PAGE */
        .hidden {
            display: none !important;
        }

        .small {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 6px;
            display: block;
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-elements">
        <div class="bg-element"></div>
        <div class="bg-element"></div>
        <div class="bg-element"></div>
    </div>

    <!-- Navigation Components -->
    <x-left-navigation />
    <div class="container">
        <x-header />
        
        <!-- Header with Integrated Navigation -->
        <header class="main-header">
            <div class="header-content">
                <!-- Centered Title Only -->
                <div class="header-titles">
                    <h1>Request Cashout</h1>
                </div>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Withdraw your earnings securely to your GCash account.</p>
            </div>
        </header>

        <!-- Cashout History Button -->
        <div class="history-button-container" style="text-align: center; margin: 20px 0;">
            <a href="{{ route('cashout.history') }}" class="nav-btn primary" style="display: inline-flex;">
                <i class="fas fa-history"></i> Cashout History
            </a>
        </div>
        
        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Cashout Form Container -->
            <div class="cashout-container">
                @php
                    use App\Models\CashOutRequest;
                    $hasPending = CashOutRequest::where('user_id', Auth::id())
                        ->where('status', 'pending')
                        ->exists();
                @endphp

                <!-- Pending Notice -->
                @if ($hasPending)
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <strong>You have a pending cashout request</strong>
                            <p>Please wait for admin approval before submitting another request.</p>
                        </div>
                    </div>
                @endif

                <!-- Success Message -->
                @if(session('success'))
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div>{{ session('success') }}</div>
                    </div>
                @endif

                <!-- Error Messages -->
                @if($errors && $errors->has('error'))
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>{{ $errors->first('error') }}</div>
                    </div>
                @elseif(session('error'))
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>{{ session('error') }}</div>
                    </div>
                @endif

                @if($errors && $errors->any())
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <strong>Please fix the following issues:</strong>
                            <ul>
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form class="cashout-form" action="{{ route('cashout.store') }}" method="POST" id="cashoutForm" novalidate>
                    @csrf

                    <input type="hidden" name="user_id" value="{{ Auth::id() }}">

                    <div class="form-group">
                        <label for="gcash_number">
                            <i class="fas fa-mobile-alt"></i> GCash Number
                        </label>
                        <input
                            id="gcash_number"
                            name="gcash_number"
                            type="text"
                            placeholder="09XXXXXXXXX or +639XXXXXXXXX"
                            value="{{ old('gcash_number') }}"
                            required
                            pattern="^(09|\+639)\d{9}$"
                            title="Enter a valid GCash number (09XXXXXXXXX or +639XXXXXXXXX)"
                            {{ $hasPending ? 'disabled' : '' }}
                        >
                        <span class="small">We will send money to this number. Do not share OTPs or passwords.</span>
                    </div>

                    <div class="form-group">
                        <label for="amount">
                            <i class="fas fa-money-bill-wave"></i> Cashout Amount
                        </label>
                        <select id="amount" name="amount" required {{ $hasPending ? 'disabled' : '' }}>
                            <option value="">-- Select Amount --</option>
                            <option value="100" {{ old('amount') == 100 ? 'selected' : '' }}>₱100</option>
                            <option value="200" {{ old('amount') == 200 ? 'selected' : '' }}>₱200</option>
                            <option value="500" {{ old('amount') == 500 ? 'selected' : '' }}>₱500</option>
                            <option value="1000" {{ old('amount') == 1000 ? 'selected' : '' }}>₱1000</option>
                        </select>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="agree_terms" name="agree_terms" required {{ $hasPending ? 'disabled' : '' }}>
                        <label for="agree_terms">
                            I confirm this is my GCash account and I will not share credentials/OTP.
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn submit-btn" id="submitBtn" {{ $hasPending ? 'disabled' : '' }}>
                            <i class="fas fa-paper-plane"></i> Submit Request
                        </button>
                        <button type="reset" class="btn reset-btn" {{ $hasPending ? 'disabled' : '' }}>
                            <i class="fas fa-redo"></i> Reset Form
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal hidden">
        <div class="modal-content success-modal">
            <div class="modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3>Cashout Request Submitted</h3>
            <p id="successMessage">Your cashout request has been received! We'll process it and notify you once completed.</p>
            <div class="form-actions" style="margin-top: 25px;">
                <button class="btn" onclick="closeSuccessModal()">
                    <i class="fas fa-check"></i> OK
                </button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Form submission handling
            const cashoutForm = document.getElementById('cashoutForm');
            const submitBtn = document.getElementById('submitBtn');
            
            cashoutForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                // Validate form
                const gcashNumber = document.getElementById('gcash_number').value;
                const amount = document.getElementById('amount').value;
                const agreeTerms = document.getElementById('agree_terms').checked;
                
                if (!gcashNumber || !amount || !agreeTerms) {
                    alert('Please fill in all required fields and agree to the terms.');
                    return;
                }
                
                // Validate GCash number format
                const gcashPattern = /^(09|\+639)\d{9}$/;
                if (!gcashPattern.test(gcashNumber)) {
                    alert('Please enter a valid GCash number (09XXXXXXXXX or +639XXXXXXXXX)');
                    return;
                }
                
                const formData = new FormData(this);
                const originalText = submitBtn.innerHTML;
                
                // Show loading state
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                
                try {
                    const response = await fetch(this.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: formData
                    });
                    
                    // Check if response is JSON
                    const contentType = response.headers.get('content-type');
                    let data;
                    
                    if (contentType && contentType.includes('application/json')) {
                        data = await response.json();
                    } else {
                        // If not JSON, it's likely a redirect or HTML response
                        // Reload the page to show server-side validation messages
                        window.location.reload();
                        return;
                    }
                    
                    if (response.ok && data.success) {
                        // Show success modal
                        showSuccessModal(data.message || 'Cashout request submitted successfully!');
                        
                        // Reset form
                        cashoutForm.reset();
                    } else {
                        // Handle errors from JSON response
                        let errorMessage = data.message || 'Failed to submit cashout request. Please try again.';
                        
                        if (data.errors) {
                            const errorList = Object.values(data.errors).flat().join(', ');
                            errorMessage = errorList;
                        }
                        
                        alert('Error: ' + errorMessage);
                    }
                } catch (error) {
                    console.error('Error submitting cashout request:', error);
                    // If there's an error parsing JSON, reload the page to show server-side messages
                    window.location.reload();
                } finally {
                    // Restore button state
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            });
        });

        // Modal functions
        function showSuccessModal(message) {
            if (message) {
                document.getElementById('successMessage').textContent = message;
            }
            document.getElementById('successModal').classList.remove('hidden');
        }

        function closeSuccessModal() {
            document.getElementById('successModal').classList.add('hidden');
            // Optionally reload the page to show updated state
            window.location.reload();
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                closeSuccessModal();
            }
        });

        // Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSuccessModal();
            }
        });
    </script>
</body>
</html>