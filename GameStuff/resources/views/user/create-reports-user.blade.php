<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Report User - GameStuff</title>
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

        /* Report Container - Made narrower like report page */
        .report-container {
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

        .report-container::before {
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

        .report-container:hover::before {
            opacity: 1;
        }

        /* User Info Section - UPDATED WITH REPORT PAGE STYLE */
        .user-info {
            background: rgba(217, 83, 79, 0.1);
            border: 1px solid rgba(217, 83, 79, 0.3);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: var(--shadow);
        }

        .user-info i {
            font-size: 1.5rem;
            color: var(--danger);
        }

        .user-info-content h3 {
            color: var(--text);
            margin-bottom: 5px;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .user-info-content p {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin: 0;
        }

        /* Warning Note - UPDATED WITH REPORT PAGE STYLE */
        .warning-note {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: var(--radius);
            padding: 16px 20px;
            margin: 20px 0;
            text-align: center;
            box-shadow: var(--shadow);
        }

        .warning-note i {
            color: var(--warning);
            margin-right: 8px;
        }

        .warning-note strong {
            color: var(--warning);
        }

        /* Form Styles - EXACT FROM REPORT PAGE */
        .report-form {
            width: 100%; /* Full width of the container */
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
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
        .form-group textarea {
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
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }

        /* File Input Styling - EXACT FROM REPORT PAGE */
        .file-input-container {
            position: relative;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: var(--dark-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
        }

        .file-input-label:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .file-input-label i {
            color: var(--primary);
            font-size: 1.1rem;
        }

        .file-input {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-name {
            margin-top: 8px;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .file-hint {
            color: var(--text-muted);
            font-size: 0.8rem;
            margin-top: 6px;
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

        /* Validation Styles - Matching Report Page Design */
        .input-group {
            margin-bottom: 25px;
            position: relative;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Invalid input styling */
        .form-group select:invalid:not(:focus):not(:placeholder-shown),
        .form-group textarea:invalid:not(:focus):not(:placeholder-shown),
        .form-group input:invalid:not(:focus):not(:placeholder-shown) {
            border-color: var(--danger);
            box-shadow: 0 0 0 3px rgba(217, 83, 79, 0.15);
        }

        /* File input invalid state */
        .file-input-container.invalid .file-input-label {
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

        .form-group.shake {
            animation: shake 0.5s ease;
        }

        /* Success state for valid fields */
        .form-group.valid select,
        .form-group.valid textarea {
            border-color: var(--success);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.15);
        }

        .file-input-container.valid .file-input-label {
            border-color: var(--success);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.15);
        }

        /* Focus states with validation */
        .form-group select:focus:invalid,
        .form-group textarea:focus:invalid {
            border-color: var(--danger);
            box-shadow: 0 0 0 3px rgba(217, 83, 79, 0.15);
        }

        .form-group select:focus:valid,
        .form-group textarea:focus:valid {
            border-color: var(--success);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.15);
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

            .report-container {
                padding: 20px;
                max-width: 500px; /* Slightly narrower on tablets */
            }

            .form-actions {
                flex-direction: column;
            }

            .user-info {
                flex-direction: column;
                text-align: center;
                gap: 10px;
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

            .report-container {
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
            <!-- Centered Title -->
            <div class="header-titles">
                <h1>Report User</h1>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Help maintain a safe community by reporting inappropriate behavior</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Report Form Container -->
            <div class="report-container">
                <!-- Success Message -->
                @if(session('success'))
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div>{{ session('success') }}</div>
                    </div>
                @endif

                <!-- Error Messages -->
                @if($errors->any())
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

                <!-- User Information -->
                @if(isset($reportedUser))
                    <div class="user-info">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div class="user-info-content">
                            <h3>Reporting User</h3>
                            <p>You are about to report <strong>{{ $reportedUser->username }}</strong> for violating our community guidelines.</p>
                        </div>
                    </div>
                    <input type="hidden" name="reported_user_id" value="{{ $reportedUser->id }}">
                @endif

                <!-- Warning Note -->
                <div class="warning-note">
                    <i class="fas fa-exclamation-circle"></i>
                    <strong>Important:</strong> Please provide accurate information and evidence. False reports may result in penalties.
                </div>

                <form class="report-form" action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data" id="reportForm">
                    @csrf

                    @if(isset($reportedUser))
                        <input type="hidden" name="reported_user_id" value="{{ $reportedUser->id }}">
                    @endif

                    <div class="form-group">
                        <label for="type">
                            <i class="fas fa-shield-alt"></i> Report Type
                        </label>
                        <select id="type" name="type" required>
                            <option value="">-- Select Report Type --</option>
                            <option value="harassment">Harassment / Abuse</option>
                            <option value="fraud">Fraud / Scamming</option>
                            <option value="spam">Spam / Advertising</option>
                            <option value="impersonation">Impersonation</option>
                            <option value="inappropriate_content">Inappropriate Content</option>
                            <option value="cheating">Cheating / Exploits</option>
                            <option value="threats">Threats / Hate Speech</option>
                        </select>
                        <div class="validation-message" id="type-validation">
                            Please select a report type
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">
                            <i class="fas fa-align-left"></i> Incident Description
                        </label>
                        <textarea id="description" name="description" rows="5" placeholder="Please provide a detailed description of the incident, including dates, times, and any relevant context..." required></textarea>
                        <div class="validation-message" id="description-validation">
                            Please provide a description of the incident
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-camera"></i> Attach Evidence (Required)
                        </label>
                        <div class="file-input-container" id="file-input-container">
                            <label class="file-input-label">
                                <i class="fas fa-upload"></i>
                                <span id="file-label-text">Choose screenshot or image evidence</span>
                            </label>
                            <input type="file" id="image" name="image" accept="image/*" class="file-input" required>
                        </div>
                        <div id="file-name" class="file-name"></div>
                        <div class="file-hint">
                            Supported formats: JPG, PNG, GIF. Max size: 5MB. Screenshots are highly recommended.
                        </div>
                        <div class="validation-message" id="image-validation">
                            Please select an image file
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn submit-btn" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> Submit Report
                        </button>
                        <button type="reset" class="btn reset-btn">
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
            <h3>Report Submitted</h3>
            <p id="successMessage">Thank you for your report. Our moderation team will review it and take appropriate action. Check your email for updates.</p>
            <div class="form-actions" style="margin-top: 25px;">
                <button class="btn" onclick="closeSuccessModal()">
                    <i class="fas fa-check"></i> OK
                </button>
            </div>
        </div>
    </div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form elements
        const reportForm = document.getElementById('reportForm');
        const submitBtn = document.getElementById('submitBtn');
        const typeSelect = document.getElementById('type');
        const descriptionTextarea = document.getElementById('description');
        const fileInput = document.getElementById('image');
        const fileInputContainer = document.getElementById('file-input-container');
        const fileName = document.getElementById('file-name');
        const fileLabelText = document.getElementById('file-label-text');
        
        // Validation elements
        const typeValidation = document.getElementById('type-validation');
        const descriptionValidation = document.getElementById('description-validation');
        const imageValidation = document.getElementById('image-validation');

        // Track if fields have been touched
        let typeTouched = false;
        let descriptionTouched = false;
        let imageTouched = false;

        // Remove browser default validation
        reportForm.setAttribute('novalidate', 'true');

        // Validation function - only shows error if field was touched or form is submitted
        function validateField(input, validationElement, message, forceShow = false) {
            const isTouched = input === typeSelect ? typeTouched : 
                             input === descriptionTextarea ? descriptionTouched : 
                             imageTouched;

            // Custom validation logic
            let isValid = true;
            
            if (input === typeSelect) {
                isValid = input.value !== '';
            } else if (input === descriptionTextarea) {
                isValid = input.value.trim().length > 0;
            } else if (input === fileInput) {
                isValid = input.files && input.files[0];
            }

            if (!isValid && (isTouched || forceShow)) {
                validationElement.textContent = message;
                validationElement.classList.add('show');
                input.closest('.form-group').classList.add('shake');
                input.style.borderColor = 'var(--danger)';
                input.style.boxShadow = '0 0 0 3px rgba(217, 83, 79, 0.15)';
                
                setTimeout(() => {
                    input.closest('.form-group').classList.remove('shake');
                }, 500);
                return false;
            } else {
                validationElement.classList.remove('show');
                if (isValid) {
                    input.closest('.form-group').classList.add('valid');
                    input.style.borderColor = 'var(--success)';
                    input.style.boxShadow = '0 0 0 3px rgba(40, 167, 69, 0.15)';
                } else {
                    input.style.borderColor = 'var(--border)';
                    input.style.boxShadow = 'none';
                }
                return true;
            }
        }

        // Real-time validation for type - only after user interacts
        typeSelect.addEventListener('focus', function() {
            typeTouched = true;
        });

        typeSelect.addEventListener('blur', function() {
            validateField(this, typeValidation, 'Please select a report type');
        });

        typeSelect.addEventListener('change', function() {
            typeTouched = true;
            validateField(this, typeValidation, 'Please select a report type');
        });

        // Real-time validation for description - only after user interacts
        descriptionTextarea.addEventListener('focus', function() {
            descriptionTouched = true;
        });

        descriptionTextarea.addEventListener('blur', function() {
            validateField(this, descriptionValidation, 'Please provide a description of the incident');
        });

        descriptionTextarea.addEventListener('input', function() {
            descriptionTouched = true;
            validateField(this, descriptionValidation, 'Please provide a description of the incident');
        });

        // File input handling with validation
        fileInput.addEventListener('focus', function() {
            imageTouched = true;
        });

        fileInput.addEventListener('change', function() {
            imageTouched = true;
            if (this.files && this.files[0]) {
                const file = this.files[0];
                
                // Validate file type
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!validTypes.includes(file.type)) {
                    validateField(this, imageValidation, 'Please select a valid image file (JPG, PNG, GIF)');
                    this.value = '';
                    fileName.textContent = '';
                    fileLabelText.textContent = 'Choose screenshot or image evidence';
                    fileInputContainer.classList.remove('valid');
                    return;
                }
                
                // Validate file size (5MB max)
                const maxSize = 5 * 1024 * 1024; // 5MB in bytes
                if (file.size > maxSize) {
                    validateField(this, imageValidation, 'File size must be less than 5MB');
                    this.value = '';
                    fileName.textContent = '';
                    fileLabelText.textContent = 'Choose screenshot or image evidence';
                    fileInputContainer.classList.remove('valid');
                    return;
                }
                
                // Valid file
                fileName.textContent = `Selected: ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                fileLabelText.textContent = 'Evidence file selected';
                validateField(this, imageValidation, 'Please select an image file');
                fileInputContainer.classList.add('valid');
            } else {
                fileName.textContent = '';
                fileLabelText.textContent = 'Choose screenshot or image evidence';
                fileInputContainer.classList.remove('valid');
                validateField(this, imageValidation, 'Please select an image file');
            }
        });

        // File input blur validation
        fileInput.addEventListener('blur', function() {
            validateField(this, imageValidation, 'Please select an image file');
        });

        // Form reset handling
        document.querySelector('button[type="reset"]').addEventListener('click', function() {
            // Clear validation messages
            [typeValidation, descriptionValidation, imageValidation].forEach(el => {
                el.classList.remove('show');
            });
            
            // Remove valid states and reset styles
            document.querySelectorAll('.form-group').forEach(el => {
                el.classList.remove('valid', 'shake');
            });
            
            // Reset input styles
            typeSelect.style.borderColor = '';
            typeSelect.style.boxShadow = '';
            descriptionTextarea.style.borderColor = '';
            descriptionTextarea.style.boxShadow = '';
            
            // Reset touched states
            typeTouched = false;
            descriptionTouched = false;
            imageTouched = false;
            
            fileInputContainer.classList.remove('valid', 'invalid');
            fileName.textContent = '';
            fileLabelText.textContent = 'Choose screenshot or image evidence';
        });

        // Form submission handling
        reportForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Mark all fields as touched when form is submitted
            typeTouched = true;
            descriptionTouched = true;
            imageTouched = true;
            
            // Validate all fields before submission (force show errors)
            const isTypeValid = validateField(typeSelect, typeValidation, 'Please select a report type', true);
            const isDescriptionValid = validateField(descriptionTextarea, descriptionValidation, 'Please provide a description of the incident', true);
            const isImageValid = validateField(fileInput, imageValidation, 'Please select an image file', true);
            
            if (!isTypeValid || !isDescriptionValid || !isImageValid) {
                // Focus on first invalid field
                if (!isTypeValid) {
                    typeSelect.focus();
                } else if (!isDescriptionValid) {
                    descriptionTextarea.focus();
                } else if (!isImageValid) {
                    fileInput.focus();
                }
                return;
            }
            
            const formData = new FormData(this);
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting Report...';
            
            try {
                const response = await fetch(this.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                if (response.ok && data.success) {
                    // Show success modal
                    showSuccessModal(data.message || 'User report submitted successfully!');
                    
                    // Reset form and validation states
                    reportForm.reset();
                    fileName.textContent = '';
                    fileLabelText.textContent = 'Choose screenshot or image evidence';
                    document.querySelectorAll('.form-group').forEach(el => {
                        el.classList.remove('valid');
                    });
                    
                    // Reset input styles
                    typeSelect.style.borderColor = '';
                    typeSelect.style.boxShadow = '';
                    descriptionTextarea.style.borderColor = '';
                    descriptionTextarea.style.boxShadow = '';
                    
                    fileInputContainer.classList.remove('valid');
                    
                    // Reset touched states after successful submission
                    typeTouched = false;
                    descriptionTouched = false;
                    imageTouched = false;
                } else {
                    // Handle server-side validation errors
                    let errorMessage = data.message || 'Failed to submit report. Please try again.';
                    
                    if (data.errors) {
                        // Show server-side validation errors
                        Object.keys(data.errors).forEach(field => {
                            const fieldElement = document.getElementById(field);
                            const validationElement = document.getElementById(`${field}-validation`);
                            if (fieldElement && validationElement) {
                                validateField(fieldElement, validationElement, data.errors[field][0], true);
                            }
                        });
                        
                        // Focus on first error field
                        const firstErrorField = Object.keys(data.errors)[0];
                        const firstErrorElement = document.getElementById(firstErrorField);
                        if (firstErrorElement) {
                            firstErrorElement.focus();
                        }
                        
                        return; // Don't show alert if we're showing field-specific errors
                    }
                    
                    alert('Error: ' + errorMessage);
                }
            } catch (error) {
                console.error('Error submitting report:', error);
                alert('Network error. Please check your connection and try again.');
            } finally {
                // Restore button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });

        // Enhanced input focus effects
        const formElements = [typeSelect, descriptionTextarea, fileInput];
        formElements.forEach(element => {
            element.addEventListener('focus', function() {
                this.closest('.form-group').classList.add('focused');
                // Reset border color on focus
                if (this.style.borderColor === 'var(--danger)') {
                    this.style.borderColor = 'var(--danger)';
                } else {
                    this.style.borderColor = 'var(--primary)';
                }
            });
            
            element.addEventListener('blur', function() {
                this.closest('.form-group').classList.remove('focused');
            });
        });

        // Auto-validate on input for better UX
        descriptionTextarea.addEventListener('input', function() {
            validateField(this, descriptionValidation, 'Please provide a description of the incident');
        });

        typeSelect.addEventListener('change', function() {
            validateField(this, typeValidation, 'Please select a report type');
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
        // Redirect to dashboard after successful submission
        setTimeout(() => {
            @if(auth()->check())
                window.location.href = "{{ route('user.dashboard') }}";
            @else
                window.location.href = "{{ route('guest.dashboard') }}";
            @endif
        }, 1500);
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