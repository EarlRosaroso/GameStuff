<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>System Announcements - GameStuff</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            /* Gaming Marketplace Color Palette */
            --primary: #c42b48;
            --primary-dark: #a82439;
            --primary-light: rgba(196, 43, 72, 0.1);
            --accent: #5c44a9;
            --accent-dark: #4a3690;
            --accent-light: rgba(92, 68, 169, 0.1);
            --danger: #d9534f;
            --warning: #ffc107;
            --success: #28a745;
            
            /* Dark Theme Colors */
            --dark-bg: #19171b;
            --dark-bg-light: #211e24;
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

        /* Header Section */
        .main-header {
            margin-bottom: 30px;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 2rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .header-logo {
            flex: 0 0 auto;
        }

        .header-titles {
            flex: 1;
            text-align: center;
            min-width: 300px;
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

        .header-subtitle {
            text-align: center;
            margin-top: 15px;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin: 5px 0;
        }

        .header-actions {
            flex: 0 0 auto;
            display: flex;
            gap: 1rem;
            align-items: flex-start;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logo-icon {
            font-size: 1.5rem;
            color: var(--primary);
        }

        .logo-text {
            font-family: 'Torus', sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 40px;
            align-items: center;
        }

        /* Announcements Container */
        .announcements-container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            width: 100%;
        }

        .announcements-container::before {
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

        .announcements-container:hover::before {
            opacity: 1;
        }

        /* Create Announcement Form */
        .create-announcement {
            background: var(--card-bg-light);
            border-radius: var(--radius);
            padding: 25px;
            margin-bottom: 30px;
            border-left: 4px solid var(--primary);
        }

        .create-announcement h2 {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            color: var(--text-light);
            font-size: 1.3rem;
            font-weight: 600;
        }

        .create-announcement h2 i {
            color: var(--primary);
        }

        /* Form Styles */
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
            resize: vertical;
            min-height: 120px;
        }

        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .form-group textarea::placeholder {
            color: var(--text-muted);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 24px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .btn.primary {
            background: var(--accent);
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
            background: var(--card-bg);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* Announcements Table */
        .announcements-table {
            background: var(--card-bg-light);
            border-radius: var(--radius);
            overflow: hidden;
            border: 1px solid var(--border);
        }

        .table-header {
            background: var(--accent-light);
            padding: 20px;
            border-bottom: 1px solid var(--border);
        }

        .table-header h2 {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-light);
            font-size: 1.3rem;
            font-weight: 600;
        }

        .table-header h2 i {
            color: var(--accent);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: rgba(255, 255, 255, 0.05);
        }

        th {
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--text-light);
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: var(--text);
        }

        tbody tr {
            transition: var(--transition);
        }

        tbody tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .message-cell {
            max-width: 400px;
            word-wrap: break-word;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            color: var(--text);
            margin-bottom: 0.5rem;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .empty-state p {
            opacity: 0.7;
        }

        /* Total Announcements - Centered */
        .total-announcements-container {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .total-announcements-badge {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--accent-light);
            border: 1px solid var(--accent);
            border-radius: 8px;
            padding: 0.75rem 1.25rem;
            color: var(--accent);
            font-weight: 600;
        }

        .total-count {
            font-size: 1.25rem;
            font-weight: 700;
        }

        .total-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Alert Styles */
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

        /* Validation Styles */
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
        .form-group textarea:invalid:not(:focus):not(:placeholder-shown) {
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
        .form-group.valid textarea {
            border-color: var(--success);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.15);
        }

        /* Focus states with validation */
        .form-group textarea:focus:invalid {
            border-color: var(--danger);
            box-shadow: 0 0 0 3px rgba(217, 83, 79, 0.15);
        }

        .form-group textarea:focus:valid {
            border-color: var(--success);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.15);
        }

        /* Success Modal */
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
        @media (max-width: 768px) {
            body {
                padding: 16px;
            }

            .header-titles h1 {
                font-size: 2rem;
            }

            .announcements-container {
                padding: 20px;
            }

            .header-content {
                flex-direction: column;
                align-items: center;
                text-align: center;
                gap: 1rem;
            }
            
            .header-titles {
                order: 2;
            }
            
            .header-logo {
                order: 1;
            }
            
            .header-actions {
                order: 3;
            }
            
            .header-subtitle {
                margin: 0.5rem 0 1.5rem 0;
                padding-top: 0.5rem;
            }
            
            th, td {
                padding: 10px 15px;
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
            
            .logo-text {
                font-size: 24px;
            }
            
            .create-announcement,
            .announcements-table {
                padding: 15px;
            }
            
            th, td {
                padding: 8px 12px;
                font-size: 0.85rem;
            }

            .modal-content {
                padding: 24px;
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

        /* Utility Classes */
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

    <div class="container">
        <!-- Header with Integrated Navigation -->
        <header class="main-header">
            <div class="header-content">
                <!-- Logo -->
                <div class="header-logo">
                    <div class="logo">
                        <i class="fas fa-gamepad logo-icon"></i>
                        <span class="logo-text">GameStuff</span>
                    </div>
                </div>

                <!-- Centered Title -->
                <div class="header-titles">
                    <h1>System Announcements</h1>
                </div>

                <!-- Navigation Actions -->
                <div class="header-actions">
                    <a href="{{ route('admin.dashboard') }}" class="btn secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Manage and broadcast important messages to all users</p>
            </div>
        </header>

        <!-- Total Announcements - Centered -->
        <div class="total-announcements-container">
            <div class="total-announcements-badge">
                <i class="fas fa-bullhorn"></i>
                <span class="total-count" id="totalCount">
                    {{ $systemAnnouncements->count() }}
                </span>
                <span class="total-label">announcements</span>
            </div>
        </div>

        <!-- Announcements Container -->
        <div class="announcements-container">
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

            <!-- Create Announcement Form -->
            <div class="create-announcement">
                <h2>
                    <i class="fas fa-bullhorn"></i>
                    Create New Announcement
                </h2>
                <form action="{{ route('admin.system-announcements.store') }}" method="POST" id="announcementForm">
                    @csrf
                    <div class="form-group">
                        <label for="message">
                            <i class="fas fa-align-left"></i> Announcement Message
                        </label>
                        <textarea id="message" name="message" placeholder="Write your announcement message here..." required></textarea>
                        <div class="validation-message" id="message-validation">
                            Please provide an announcement message
                        </div>
                    </div>
                    <button type="submit" class="btn primary" id="submitBtn">
                        <i class="fas fa-paper-plane"></i> Send Announcement
                    </button>
                </form>
            </div>

            <!-- Previous Announcements -->
            <div class="announcements-table">
                <div class="table-header">
                    <h2>
                        <i class="fas fa-history"></i>
                        Previous Announcements
                    </h2>
                </div>
                
                @if($systemAnnouncements->count() > 0)
                    <table id="announcementsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Message</th>
                                <th>Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($systemAnnouncements as $notif)
                                <tr class="announcement-row">
                                    <td>{{ $notif->id }}</td>
                                    <td class="message-cell">
                                        @php
                                            // Decode data if it's JSON
                                            $data = is_string($notif->data) ? json_decode($notif->data, true) : $notif->data;
                                        @endphp

                                        {{ $data['message'] ?? 'N/A' }}
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($notif->created_at)->format('M j, Y g:i A') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-state">
                        <i class="fas fa-bullhorn"></i>
                        <h3>No Announcements Yet</h3>
                        <p>Create your first announcement to get started</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal hidden">
        <div class="modal-content success-modal">
            <div class="modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3>Announcement Sent</h3>
            <p id="successMessage">Your announcement has been successfully sent to all users!</p>
            <div style="margin-top: 25px;">
                <button class="btn primary" onclick="closeSuccessModal()">
                    <i class="fas fa-check"></i> OK
                </button>
            </div>
        </div>
    </div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form elements
        const announcementForm = document.getElementById('announcementForm');
        const submitBtn = document.getElementById('submitBtn');
        const messageTextarea = document.getElementById('message');
        const messageValidation = document.getElementById('message-validation');

        // Track if field has been touched
        let messageTouched = false;

        // Remove browser default validation
        announcementForm.setAttribute('novalidate', 'true');

        // Validation function - only shows error if field was touched or form is submitted
        function validateField(input, validationElement, message, forceShow = false) {
            const isTouched = input === messageTextarea ? messageTouched : false;

            // Custom validation logic
            let isValid = true;
            
            if (input === messageTextarea) {
                isValid = input.value.trim().length > 0;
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

        // Real-time validation for message - only after user interacts
        messageTextarea.addEventListener('focus', function() {
            messageTouched = true;
        });

        messageTextarea.addEventListener('blur', function() {
            validateField(this, messageValidation, 'Please provide an announcement message');
        });

        messageTextarea.addEventListener('input', function() {
            messageTouched = true;
            validateField(this, messageValidation, 'Please provide an announcement message');
        });

        // Form submission handling
        announcementForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Mark field as touched when form is submitted
            messageTouched = true;
            
            // Validate field before submission (force show errors)
            const isMessageValid = validateField(messageTextarea, messageValidation, 'Please provide an announcement message', true);
            
            if (!isMessageValid) {
                // Focus on invalid field
                messageTextarea.focus();
                return;
            }
            
            const formData = new FormData(this);
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            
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
                    showSuccessModal(data.message || 'Announcement sent successfully!');
                    
                    // Reset form and validation states
                    announcementForm.reset();
                    document.querySelectorAll('.form-group').forEach(el => {
                        el.classList.remove('valid');
                    });
                    
                    // Reset input styles
                    messageTextarea.style.borderColor = '';
                    messageTextarea.style.boxShadow = '';
                    
                    // Reset touched state after successful submission
                    messageTouched = false;
                    
                    // Update total count
                    const totalCount = document.getElementById('totalCount');
                    if (totalCount) {
                        totalCount.textContent = parseInt(totalCount.textContent) + 1;
                    }
                    
                    // Refresh the page after a delay to show the new announcement
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    // Handle server-side validation errors
                    let errorMessage = data.message || 'Failed to send announcement. Please try again.';
                    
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
                console.error('Error sending announcement:', error);
                alert('Network error. Please check your connection and try again.');
            } finally {
                // Restore button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Announcement';
            }
        });

        // Enhanced input focus effects
        messageTextarea.addEventListener('focus', function() {
            this.closest('.form-group').classList.add('focused');
            // Reset border color on focus
            if (this.style.borderColor === 'var(--danger)') {
                this.style.borderColor = 'var(--danger)';
            } else {
                this.style.borderColor = 'var(--primary)';
            }
        });
        
        messageTextarea.addEventListener('blur', function() {
            this.closest('.form-group').classList.remove('focused');
        });

        // Auto-validate on input for better UX
        messageTextarea.addEventListener('input', function() {
            validateField(this, messageValidation, 'Please provide an announcement message');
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