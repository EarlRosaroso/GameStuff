<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Profile - GameStuff</title>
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

        /* Profile Tabs */
        .profile-tabs {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .tab-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .tab-btn:hover {
            background: var(--card-bg);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .tab-btn.active {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .tab-btn.danger {
            background: rgba(217, 83, 79, 0.1);
            border-color: var(--danger);
            color: var(--danger);
        }

        .tab-btn.danger:hover {
            background: var(--danger);
            color: white;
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
            display: none;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .profile-section.active {
            display: block;
            animation: fadeIn 0.4s ease;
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

        /* Profile Content */
        .profile-content {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 40px;
            align-items: start;
        }

        .profile-avatar-section {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .profile-avatar {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid var(--accent);
            margin: 0 auto;
            position: relative;
        }

        .avatar-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(92,68,169,0.08), rgba(196,43,72,0.04));
            color: var(--text-light);
            font-size: 4rem;
        }

        .avatar-placeholder i {
            font-size: 3rem;
            color: var(--text-muted);
        }

        /* Profile Rating */
        .profile-rating {
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
        }

        .stars-display {
            margin-bottom: 16px;
        }

        .stars-display i {
            font-size: 1.4rem;
            margin: 0 2px;
            color: var(--warning);
        }

        .stars-display i.far {
            color: var(--text-muted);
        }

        .rating-info {
            display: block;
            margin-top: 8px;
        }

        .average-rating {
            font-weight: 600;
            color: var(--text);
        }

        .ratings-count {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .stars-buttons {
            margin-top: 16px;
        }

        .stars-buttons label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-light);
            font-weight: 500;
        }

        .star-buttons-container {
            display: flex;
            justify-content: center;
            gap: 4px;
        }

        .rate-star {
            background: none;
            border: none;
            font-size: 1.8rem;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
            padding: 4px;
        }

        .rate-star:hover {
            color: var(--warning);
            transform: scale(1.2);
        }

        /* Profile Info */
        .profile-info {
            flex: 1;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .info-item.full-width {
            grid-column: 1 / -1;
        }

        .info-item label {
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .info-value {
            color: var(--text);
            font-size: 1rem;
        }

        .info-value.muted {
            color: var(--text-muted);
            font-style: italic;
        }

        .steam-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }

        .steam-link:hover {
            color: var(--accent);
        }

        .bio-text {
            line-height: 1.6;
            color: var(--text);
            background: var(--card-bg-light);
            padding: 16px;
            border-radius: var(--radius);
            border: 1px solid var(--border);
        }

        /* Forms */
        .profile-form, .settings-form {
            width: 100%;
            max-width: 800px;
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
            position: relative;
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

        /* Invalid input styling - ADDED FROM LOGIN PAGE */
        .form-group input:invalid:not(:focus):not(:placeholder-shown),
        .form-group textarea:invalid:not(:focus):not(:placeholder-shown) {
            border-color: var(--danger);
            box-shadow: 0 0 0 3px rgba(217, 83, 79, 0.15);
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

        /* Custom Validation Message - ADDED FROM LOGIN PAGE */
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

        /* Shake animation for invalid fields - ADDED FROM LOGIN PAGE */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .form-group.shake {
            animation: shake 0.5s ease;
        }

        /* Image Upload */
        .image-upload-area {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 30px;
            align-items: start;
        }

        .current-image {
            text-align: center;
        }

        .current-image label {
            display: block;
            margin-bottom: 12px;
            font-weight: 500;
            color: var(--text-light);
        }

        .upload-controls {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .file-input-wrapper {
            position: relative;
        }

        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: -9999px;
        }

        .file-input-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--accent);
            color: white;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            text-align: center;
        }

        .file-input-label:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
        }

        .file-hint {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .image-preview {
            margin-top: 16px;
            text-align: center;
        }

        .image-preview label {
            display: block;
            margin-bottom: 12px;
            font-weight: 500;
            color: var(--text-light);
        }

        .preview-image-container {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--accent);
            margin: 0 auto;
        }

        .preview-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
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

        /* Settings */
        .settings-content {
            width: 100%;
            max-width: 800px;
        }

        .divider {
            height: 1px;
            background: var(--border);
            margin: 32px 0;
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

        /* Steam Linking */
        .steam-linking {
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
        }

        .steam-unlinked {
            text-align: center;
        }

        .steam-unlinked p {
            margin-bottom: 16px;
            color: var(--text);
        }

        .steam-link-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #1b2838 0%, #2a475e 100%);
            color: white;
            text-decoration: none;
            border-radius: var(--radius);
            font-weight: 600;
            transition: var(--transition);
        }

        .steam-link-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(27, 40, 56, 0.4);
        }

        .steam-linked {
            text-align: center;
        }

        .steam-status {
            display: flex;
            align-items: center;
            gap: 12px;
            justify-content: center;
            margin-bottom: 12px;
            font-weight: 600;
            color: var(--text-light);
        }

        .steam-id {
            color: var(--text-muted);
            margin-bottom: 16px;
            font-family: monospace;
        }

        /* MODAL STYLES - ADDED FROM DASHBOARD CODE */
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

        .modal-content {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 40px;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: var(--shadow-lg);
        }

        .modal-icon {
            font-size: 4rem;
            margin: 0 auto 24px;
            display: block;
            color: var(--primary);
        }

        .modal h3,
        .modal-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--text);
            letter-spacing: -0.3px;
        }

        .modal-title {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 24px;
        }

        /* Center content for informational and warning modals (e.g., logout/steam prompts) */
        .modal-content.modal-info,
        .modal-content.modal-warning {
            text-align: center;
        }

        .modal p {
            color: var(--text-muted);
            margin-bottom: 28px;
            line-height: 1.7;
            font-size: 1rem;
        }

        .modal-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .modal-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 28px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .modal-btn.primary {
            background: var(--accent);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .modal-btn.primary:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .modal-btn.secondary {
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .modal-btn.secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .close-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1.4rem;
            transition: var(--transition);
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .close-btn:hover {
            color: var(--danger);
            background: rgba(217, 85, 79, 0.1);
        }

        /* Utility Classes */
        .hidden {
            display: none !important;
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
        @media (max-width: 1024px) {
            .profile-content {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .profile-avatar-section {
                align-items: center;
                text-align: center;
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
            
            .profile-tabs {
                flex-direction: column;
                align-items: stretch;
            }
            
            .tab-btn {
                justify-content: center;
            }
            
            .profile-section {
                padding: 20px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .image-upload-area {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .codes-list {
                grid-template-columns: 1fr;
            }

            .modal-content {
                padding: 28px;
            }

            .modal-buttons {
                flex-direction: column;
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
            
            .profile-avatar {
                width: 150px;
                height: 150px;
            }

            .modal-content {
                padding: 20px;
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
                
                <h1>User Profile</h1>

                <!-- Navigation Tabs (moved into header) -->
                <div class="profile-tabs">
                    @if (auth()->check() && auth()->id() === $user->id)
                        <button class="tab-btn active" data-tab="view">
                            <i class="fas fa-user"></i> View Profile
                        </button>
                        <button class="tab-btn" data-tab="edit">
                            <i class="fas fa-edit"></i> Edit Profile
                        </button>
                        <button class="tab-btn" data-tab="settings">
                            <i class="fas fa-cog"></i> Account Settings
                        </button>
                    @endif

                    @if (auth()->check() && auth()->id() !== $user->id)
                        <a href="{{ route('user.message', $user->id) }}" class="tab-btn">
                            <i class="fas fa-envelope"></i> Message
                        </a>
                        <a href="{{ route('reports.create.user', ['reported_user_id' => $user->id]) }}" class="tab-btn danger">
                            <i class="fas fa-flag"></i> Report User
                        </a>
                    @endif
                </div>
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
                Please check the form for errors.
            </div>
        @endif

        <!-- View Profile Section -->
        <div id="view-section" class="profile-section active">
            <div class="section-header">
                <h2>
                    @auth
                        @if(auth()->user()->username === $user->username)
                            Your Profile Info
                        @else
                            {{ $user->username }}'s GameStuff Profile
                        @endif
                    @else
                        {{ $user->username }}'s GameStuff Profile
                    @endauth
                </h2>
            </div>

            <div class="profile-content">
                <div class="profile-avatar-section">
                    <div class="profile-avatar">
                        @if($profile && $profile->profile_picture)
                            <img src="{{ Storage::url($profile->profile_picture) }}?v={{ $profile->updated_at->timestamp }}" 
                                alt="Profile Picture" 
                                class="avatar-image"
                                id="current-avatar-image"
                                onerror="handleImageError(this)" />
                            <div class="avatar-placeholder" id="avatar-placeholder" style="display: none;">
                                <i class="fas fa-user"></i>
                            </div>
                        @else
                            <div class="avatar-placeholder" id="avatar-placeholder">
                                <i class="fas fa-user"></i>
                            </div>
                        @endif
                    </div>

                    <!-- Seller Rating moved here -->
                    <div class="profile-rating">
                        <div class="stars-display">
                            @php
                                $average = $user->ratingsReceived()->avg('rating') ?? 0;
                                $count = $user->ratingsReceived()->count();
                                $fullStars = floor($average);
                                $halfStar = ($average - $fullStars) >= 0.5;
                            @endphp

                            @for ($i = 1; $i <= 5; $i++)
                                @if ($i <= $fullStars)
                                    <i class="fas fa-star filled"></i>
                                @elseif ($i == $fullStars + 1 && $halfStar)
                                    <i class="fas fa-star-half-alt filled"></i>
                                @else
                                    <i class="far fa-star"></i>
                                @endif
                            @endfor

                            <span class="rating-info">
                                <span class="average-rating">{{ number_format($average, 1) }}/5</span>
                                <span class="ratings-count">({{ $count }} rating{{ $count !== 1 ? 's' : '' }})</span>
                            </span>
                        </div>

                        @auth
                            @if(auth()->user()->id !== $user->id)
                                <div class="stars-buttons">
                                    <label>Rate this seller:</label>
                                    <div class="star-buttons-container">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <button type="button" class="rate-star" data-rating="{{ $i }}">★</button>
                                        @endfor
                                    </div>
                                </div>
                            @endif
                        @endauth
                    </div>
                </div>

                <div class="profile-info">
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Username</label>
                            <span class="info-value">{{ $user->username }}</span>
                        </div>
                        <div class="info-item">
                            <label>Profile Code</label>
                            <span class="info-value">{{ $profile->profile_code ?? 'No profile code' }}</span>
                        </div>
                        <div class="info-item">
                            <label>Steam Profile</label>
                            @if ($user->steam_id)
                                <a href="https://steamcommunity.com/profiles/{{ $user->steam_id }}" 
                                target="_blank" 
                                class="steam-link">
                                    <i class="fab fa-steam"></i>
                                    View Steam Profile
                                </a>
                            @else
                                <span class="info-value muted">Not linked</span>
                            @endif
                        </div>
                        <div class="info-item full-width">
                            <label>Bio</label>
                            <p class="bio-text">{{ $profile->bio ?? 'No bio yet' }}</p>
                        </div>
                        <div class="info-item">
                            <label>Location</label>
                            <span class="info-value">{{ $profile->location ?? 'No location set' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Profile Section -->
        <div id="edit-section" class="profile-section">
            <div class="section-header">
                <h2>Edit Profile</h2>
            </div>

            <form id="editProfileForm" action="{{ route('user.profile.update') }}" method="POST" enctype="multipart/form-data" class="profile-form" novalidate>
                @csrf

                <!-- Profile Picture -->
                <div class="form-section">
                    <h3>Profile Picture</h3>
                    <div class="image-upload-area">
                        <div class="current-image">
                            <label>Current Image</label>
                            <div class="profile-avatar">
                                @if($profile && $profile->profile_picture)
                                    <img src="{{ Storage::url($profile->profile_picture) }}?v={{ $profile->updated_at->timestamp }}" 
                                        alt="Profile Picture" 
                                        class="avatar-image"
                                        id="current-avatar-image"
                                        onerror="handleImageError(this)" />
                                    <div class="avatar-placeholder" id="avatar-placeholder" style="display: none;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                @else
                                    <div class="avatar-placeholder" id="avatar-placeholder">
                                        <i class="fas fa-user"></i>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="upload-controls">
                            <div class="file-input-wrapper">
                                <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/gif" onchange="previewImage(this)">
                                <label for="profile_picture" class="file-input-label">
                                    <i class="fas fa-upload"></i>
                                    Choose New Image
                                </label>
                            </div>
                            <small class="file-hint">Accepted: JPG, PNG, GIF (Max 5MB)</small>
                            
                            <div id="new-image-preview" class="image-preview hidden">
                                <label>New Image Preview</label>
                                <div class="preview-image-container">
                                    <img id="preview-img" class="preview-image" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bio -->
                <div class="form-section">
                    <h3>Bio</h3>
                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio" rows="4" placeholder="Tell us about yourself...">{{ old('bio', $profile->bio ?? '') }}</textarea>
                        <div class="validation-message" id="bio-validation">
                            Please enter a bio
                        </div>
                    </div>
                </div>

                <!-- Location -->
                <div class="form-section">
                    <h3>Location</h3>
                    <div class="form-group">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location" 
                            value="{{ old('location', $profile->location ?? '') }}" 
                            placeholder="Enter your location">
                        <div class="validation-message" id="location-validation">
                            Please enter your location
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn primary" id="saveProfileBtn">
                        <i class="fas fa-save"></i> Save Profile
                    </button>
                    <button type="button" class="btn secondary" id="cancelEditBtn">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Account Settings Section -->
        <div id="settings-section" class="profile-section">
            <div class="section-header">
                <h2>Account Settings</h2>
            </div>

            <div class="settings-content">
                
                <!-- Change Email -->
                <form method="POST" action="{{ route('account.change-email') }}" class="settings-form" id="changeEmailForm" novalidate>
                    @csrf
                    <div class="form-section">
                        <h3>Change Email</h3>

                        <div class="form-group">
                            <label for="current_email">Current Email</label>
                            <input type="email" id="current_email" value="@php
                                $email = auth()->user()->email;
                                if ($email) {
                                    $parts = explode('@', $email);
                                    $censoredUsername = substr($parts[0], 0, 2) . '***';
                                    echo $censoredUsername . '@' . $parts[1];
                                } else {
                                    echo '***@***';
                                }
                            @endphp" readonly class="readonly-input">
                        </div>

                        <div class="form-group">
                            <label for="new_email">New Email</label>
                            <input type="email" id="new_email" name="new_email" required>
                            <div class="validation-message" id="new-email-validation">
                                Please enter a valid email address
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_email_confirmation">Confirm New Email</label>
                            <input type="email" id="new_email_confirmation" name="new_email_confirmation" required>
                            <div class="validation-message" id="confirm-email-validation">
                                Please confirm your email address
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="current_password_email">Current Password</label>
                            <input type="password" id="current_password_email" name="current_password" required>
                            <div class="validation-message" id="email-password-validation">
                                Please enter your current password
                            </div>
                        </div>

                        <button type="submit" class="btn primary" id="updateEmailBtn">
                            <i class="fas fa-envelope"></i> Update Email
                        </button>
                    </div>
                </form>

                <div class="divider"></div>

                <!-- Change Password -->
                <form method="POST" action="{{ route('account.change-password') }}" class="settings-form" id="changePasswordForm" novalidate>
                    @csrf
                    <div class="form-section">
                        <h3>Change Password</h3>

                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                            <div class="validation-message" id="current-password-validation">
                                Please enter your current password
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required minlength="8">
                            <div class="validation-message" id="new-password-validation">
                                Please enter a new password (minimum 8 characters)
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="new_password_confirmation">Confirm New Password</label>
                            <input type="password" id="new_password_confirmation" name="new_password_confirmation" required>
                            <div class="validation-message" id="confirm-password-validation">
                                Please confirm your new password
                            </div>
                        </div>

                        <button type="submit" class="btn primary" id="changePasswordBtn">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </div>
                </form>

                <div class="divider"></div>

                <!-- Two-Factor Authentication -->
                <div class="form-section">
                    <h3><i class="fas fa-shield-alt"></i> Two-Factor Authentication</h3>
                    <div class="two-factor-auth">
                        @if(auth()->user()->two_factor_enabled)
                            <!-- 2FA is Enabled -->
                            <div class="tfa-status enabled">
                                <div class="status-indicator">
                                    <i class="fas fa-shield-check"></i>
                                    <span>Two-Factor Authentication is <strong style="color: var(--accent);">Enabled</strong></span>
                                </div>
                                
                                <p class="tfa-description">
                                    Your account is protected with email-based two-factor authentication. 
                                    Verification codes are sent to: <strong>
                                        @php
                                            $email = auth()->user()->two_factor_email;
                                            // Censor the email - show first 2 characters, then ***, then domain
                                            if ($email) {
                                                $parts = explode('@', $email);
                                                if (count($parts) === 2) {
                                                    $username = $parts[0];
                                                    $domain = $parts[1];
                                                    $censoredUsername = substr($username, 0, 2) . '***';
                                                    echo $censoredUsername . '@' . $domain;
                                                } else {
                                                    echo '***@***';
                                                }
                                            } else {
                                                echo '***@***';
                                            }
                                        @endphp
                                    </strong>
                                </p>
                                
                                <!-- Show Recovery Codes -->
                                <div class="recovery-codes-section">
                                    <button type="button" class="btn secondary" onclick="toggleRecoveryCodes()">
                                        <i class="fas fa-key"></i> Manage Recovery Codes
                                    </button>
                                    
                                    <div id="recovery-codes" class="recovery-codes hidden">
                                        <h4><i class="fas fa-life-ring"></i> Recovery Codes</h4>
                                        <p class="warning-text">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            Save these codes in a secure place. Each code can be used once if you can't access your email.
                                        </p>
                                        
                                        @if(auth()->user()->two_factor_recovery_codes && count(auth()->user()->two_factor_recovery_codes) > 0)
                                            <div class="codes-list">
                                                @foreach(auth()->user()->two_factor_recovery_codes as $code)
                                                    <code>{{ $code }}</code>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                No recovery codes generated yet. Generate new codes below.
                                            </div>
                                        @endif
                                        
                                        <form method="POST" action="{{ route('two-factor.recovery-codes') }}">
                                            @csrf
                                            <button type="submit" class="btn secondary">
                                                <i class="fas fa-refresh"></i> Generate New Codes
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Disable 2FA -->
                                <form method="POST" action="{{ route('two-factor.disable') }}" class="disable-2fa-form" id="disable2faForm" novalidate>
                                    @csrf
                                    @method('DELETE')
                                    <div class="form-group">
                                        <label for="disable_password">
                                            <i class="fas fa-lock"></i> Current Password to Disable 2FA
                                        </label>
                                        <input type="password" id="disable_password" name="password" required 
                                            placeholder="Enter your current password">
                                        <div class="validation-message" id="disable-password-validation">
                                            Please enter your current password to disable 2FA
                                        </div>
                                    </div>
                                    <button type="submit" class="btn danger" id="disable2faBtn">
                                        <i class="fas fa-shield-slash"></i> Disable Two-Factor Authentication
                                    </button>
                                </form>
                            </div>
                        @else
                            <!-- 2FA is Disabled -->
                            <div class="tfa-status disabled">
                                <div class="status-indicator">
                                    <i class="fas fa-shield-slash"></i>
                                    <span>Two-Factor Authentication is <strong style="color: var(--warning);">Disabled</strong></span>
                                </div>
                                
                                <p class="tfa-description">
                                    Two-factor authentication adds an extra layer of security to your account by requiring a verification code sent to your email when signing in. This prevents unauthorized access even if your password is compromised.
                                </p>

                                <!-- Enable 2FA -->
                                <a href="{{ route('two-factor.setup') }}" class="btn primary">
                                    <i class="fas fa-shield-alt"></i> Set Up Two-Factor Authentication
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Steam Account Linking -->
                <div class="form-section">
                    <h3>Steam Account</h3>
                    <div class="steam-linking">
                        @if (!auth()->user()->steam_id)
                            <div class="steam-unlinked">
                                <p>Link your Steam account to access inventory features</p>
                                <a href="{{ route('steam.login') }}" class="steam-link-btn">
                                    Link Steam Account
                                </a>
                            </div>
                        @else
                            <div class="steam-linked">
                                <div class="steam-status">
                                    <i class="fab fa-steam"></i>
                                    <span>Steam Account Linked</span>
                                </div>
                                <p class="steam-id">Steam ID: {{ auth()->user()->steam_id }}</p>
                                <a href="https://steamcommunity.com/profiles/{{ auth()->user()->steam_id }}" 
                                    target="_blank" 
                                    class="btn secondary">
                                    <i class="fab fa-steam"></i> View Steam Profile
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Profile Page JavaScript - Only profile-specific functionality
        document.addEventListener('DOMContentLoaded', function() {
            initializeTabs();
            initializeAutoHideAlerts();
            initializeCancelButton();
            initializeFormValidation();
        });

        // Initialize form validation for all forms
        function initializeFormValidation() {
            const forms = [
                {
                    form: document.getElementById('editProfileForm'),
                    fields: [
                        { id: 'bio', validationId: 'bio-validation', message: 'Please enter a bio' },
                        { id: 'location', validationId: 'location-validation', message: 'Please enter your location' }
                    ],
                    submitBtn: document.getElementById('saveProfileBtn')
                },
                {
                    form: document.getElementById('changeEmailForm'),
                    fields: [
                        { id: 'new_email', validationId: 'new-email-validation', message: 'Please enter a valid email address' },
                        { id: 'new_email_confirmation', validationId: 'confirm-email-validation', message: 'Please confirm your email address' },
                        { id: 'current_password_email', validationId: 'email-password-validation', message: 'Please enter your current password' }
                    ],
                    submitBtn: document.getElementById('updateEmailBtn')
                },
                {
                    form: document.getElementById('changePasswordForm'),
                    fields: [
                        { id: 'current_password', validationId: 'current-password-validation', message: 'Please enter your current password' },
                        { id: 'new_password', validationId: 'new-password-validation', message: 'Please enter a new password (minimum 8 characters)' },
                        { id: 'new_password_confirmation', validationId: 'confirm-password-validation', message: 'Please confirm your new password' }
                    ],
                    submitBtn: document.getElementById('changePasswordBtn')
                },
                {
                    form: document.getElementById('disable2faForm'),
                    fields: [
                        { id: 'disable_password', validationId: 'disable-password-validation', message: 'Please enter your current password to disable 2FA' }
                    ],
                    submitBtn: document.getElementById('disable2faBtn')
                }
            ];

            forms.forEach(formConfig => {
                if (formConfig.form) {
                    initializeFormValidationForForm(formConfig);
                }
            });
        }

        // Initialize validation for a specific form
        function initializeFormValidationForForm(formConfig) {
            const { form, fields, submitBtn } = formConfig;

            // Real-time validation on blur
            fields.forEach(fieldConfig => {
                const input = document.getElementById(fieldConfig.id);
                const validation = document.getElementById(fieldConfig.validationId);

                if (input && validation) {
                    input.addEventListener('blur', function() {
                        validateField(input, validation, fieldConfig.message);
                    });

                    input.addEventListener('input', function() {
                        if (this.validity.valid) {
                            validation.classList.remove('show');
                            this.parentElement.classList.remove('shake');
                        }
                    });
                }
            });

            // Form submission validation
            form.addEventListener('submit', function(e) {
                let isValid = true;

                fields.forEach(fieldConfig => {
                    const input = document.getElementById(fieldConfig.id);
                    const validation = document.getElementById(fieldConfig.validationId);

                    if (input && validation) {
                        if (!validateField(input, validation, fieldConfig.message)) {
                            isValid = false;
                        }
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    // Focus on first invalid field
                    const firstInvalidField = fields.find(fieldConfig => {
                        const input = document.getElementById(fieldConfig.id);
                        return input && !input.validity.valid;
                    });
                    
                    if (firstInvalidField) {
                        document.getElementById(firstInvalidField.id).focus();
                    }
                    return;
                }

                // If validation passes, show loading state
                if (submitBtn) {
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    submitBtn.disabled = true;

                    // Re-enable button after 5 seconds in case submission fails
                    setTimeout(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }, 5000);
                }
            });
        }

        // Validate individual field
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

        // Initialize cancel button functionality
        function initializeCancelButton() {
            const cancelBtn = document.getElementById('cancelEditBtn');
            const editForm = document.getElementById('editProfileForm');
            
            if (cancelBtn && editForm) {
                cancelBtn.addEventListener('click', function() {
                    // Store original values before resetting
                    const originalBio = '{{ old('bio', $profile->bio ?? '') }}';
                    const originalLocation = '{{ old('location', $profile->location ?? '') }}';
                    
                    // Reset form to original values
                    document.getElementById('bio').value = originalBio;
                    document.getElementById('location').value = originalLocation;
                    
                    // Clear file input and preview
                    const fileInput = document.getElementById('profile_picture');
                    fileInput.value = '';
                    
                    const previewContainer = document.getElementById('new-image-preview');
                    previewContainer.classList.add('hidden');
                    
                    // Clear validation messages
                    document.querySelectorAll('.validation-message').forEach(msg => {
                        msg.classList.remove('show');
                    });
                    
                    // Show success message that changes were cancelled
                    showCancelMessage();
                });
            }
        }

        // Show cancel confirmation message
        function showCancelMessage() {
            // Remove any existing cancel message
            const existingMessage = document.getElementById('cancel-message');
            if (existingMessage) {
                existingMessage.remove();
            }
            
            // Create and show new message
            const message = document.createElement('div');
            message.id = 'cancel-message';
            message.className = 'alert alert-info';
            message.innerHTML = `
                <i class="fas fa-info-circle"></i>
                Changes cancelled. Form has been reset to original values.
            `;
            
            // Insert message after the section header
            const sectionHeader = document.querySelector('#edit-section .section-header');
            sectionHeader.parentNode.insertBefore(message, sectionHeader.nextSibling);
            
            // Auto-remove message after 3 seconds
            setTimeout(() => {
                if (message.parentNode) {
                    message.style.transition = 'opacity 0.5s ease';
                    message.style.opacity = '0';
                    setTimeout(() => {
                        if (message.parentNode) {
                            message.remove();
                        }
                    }, 500);
                }
            }, 3000);
        }

        // Tab Navigation
        function initializeTabs() {
            const tabButtons = document.querySelectorAll('.tab-btn');
            const profileSections = document.querySelectorAll('.profile-section');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const targetTab = this.getAttribute('data-tab');
                    
                    // Update active tab
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Show target section
                    profileSections.forEach(section => {
                        section.classList.remove('active');
                        if (section.id === `${targetTab}-section`) {
                            section.classList.add('active');
                            
                            // Refresh ALL images when switching to view tab
                            if (targetTab === 'view') {
                                setTimeout(refreshAvatarImages, 100);
                            }
                        }
                    });
                });
            });
        }

        // Auto-hide success alerts
        function initializeAutoHideAlerts() {
            const successAlert = document.getElementById('success-alert');
            if (successAlert) {
                setTimeout(() => {
                    successAlert.style.transition = 'opacity 0.5s ease';
                    successAlert.style.opacity = '0';
                    setTimeout(() => successAlert.remove(), 500);
                }, 5000);
            }
        }

// Better image error handling
function handleImageError(img) {
    img.style.display = 'none';
    const placeholder = img.nextElementSibling;
    if (placeholder && placeholder.classList.contains('avatar-placeholder')) {
        placeholder.style.display = 'flex';
    }
}

// Enhanced image preview with better feedback
function previewImage(input) {
    const preview = document.getElementById('preview-img');
    const previewContainer = document.getElementById('new-image-preview');

    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
            showImageError('File size must be less than 5MB');
            input.value = '';
            return;
        }
        
        // Validate file type
        const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!validTypes.includes(file.type)) {
            showImageError('Please select a valid image file (JPG, PNG, GIF)');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            previewContainer.classList.remove('hidden');
            hideImageError();
        };
        reader.readAsDataURL(file);
    } else {
        previewContainer.classList.add('hidden');
    }
}

// Show image upload errors
function showImageError(message) {
    // Remove any existing error message
    hideImageError();
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'alert alert-danger';
    errorDiv.id = 'image-upload-error';
    errorDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
    
    const uploadControls = document.querySelector('.upload-controls');
    uploadControls.insertBefore(errorDiv, uploadControls.firstChild);
    
    // Auto-remove after 5 seconds
    setTimeout(hideImageError, 5000);
}

function hideImageError() {
    const existingError = document.getElementById('image-upload-error');
    if (existingError) {
        existingError.remove();
    }
}

    function refreshAvatarImages() {
        const timestamp = new Date().getTime();
        console.log('Refreshing images with timestamp:', timestamp);
        
        // Refresh profile page images
        const avatarImages = document.querySelectorAll('.avatar-image');
        avatarImages.forEach(img => {
            if (img.src.includes('profile-pictures')) {
                const baseSrc = img.src.split('?')[0];
                img.src = baseSrc + `?v=${timestamp}`;
                
                // Force reload
                img.style.display = 'none';
                setTimeout(() => {
                    img.style.display = 'block';
                }, 50);
            }
        });
        
        // DIRECT APPROACH: Refresh header image immediately
        refreshHeaderProfileImageDirect();
        
        console.log('All avatar images refreshed');
    }

    // Direct function to refresh header image
    function refreshHeaderProfileImageDirect() {
        const headerProfileImg = document.querySelector('#header-profile-image');
        if (headerProfileImg) {
            const timestamp = new Date().getTime();
            const currentSrc = headerProfileImg.src.split('?')[0];
            headerProfileImg.src = currentSrc + `?v=${timestamp}`;
            console.log('Header profile image refreshed directly');
        } else {
            console.log('Header profile image not found');
        }
    }

    // Also call this when page loads if there's a success message
    document.addEventListener('DOMContentLoaded', function() {
        const successAlert = document.getElementById('success-alert');
        if (successAlert && successAlert.textContent.includes('updated')) {
            setTimeout(refreshAvatarImages, 500);
        }
    });

// Force reload header after profile update
function forceHeaderReload() {
    // This will force the header to reload its profile image
    const headerProfileImages = document.querySelectorAll('#header-profile-image, .profile-circle img');
    
    headerProfileImages.forEach(img => {
        if (img.src.includes('profile-pictures')) {
            const timestamp = new Date().getTime();
            const baseSrc = img.src.split('?')[0];
            img.src = baseSrc + `?v=${timestamp}`;
        }
    });
}

// Call this when switching to view tab or after successful update
function refreshAllProfileImages() {
    refreshAvatarImages();
    forceHeaderReload();
}
// Check if we just updated the profile and need to refresh
document.addEventListener('DOMContentLoaded', function() {
    // Check for success message indicating recent update
    const successAlert = document.getElementById('success-alert');
    if (successAlert && successAlert.textContent.includes('updated')) {
        // Refresh images immediately
        setTimeout(refreshAvatarImages, 500);
    }
    
    // Also refresh when switching to view tab
    const viewTabBtn = document.querySelector('[data-tab="view"]');
    if (viewTabBtn) {
        viewTabBtn.addEventListener('click', function() {
            setTimeout(refreshAvatarImages, 100);
        });
    }
});

        // Two-Factor Authentication Functions
        function toggleRecoveryCodes() {
            const recoveryCodes = document.getElementById('recovery-codes');
            recoveryCodes.classList.toggle('hidden');
        }

        // Handle user rating input
        document.addEventListener('DOMContentLoaded', function() {
            const starButtons = document.querySelectorAll('.stars-buttons .rate-star');
            const starsDisplay = document.querySelector('.stars-display');
            const averageRatingSpan = starsDisplay ? starsDisplay.querySelector('.average-rating') : null;
            const ratingsCountSpan = starsDisplay ? starsDisplay.querySelector('.ratings-count') : null;

            function renderStars(avgRating, totalRatings) {
                if (!starsDisplay) return;

                let html = '';
                const fullStars = Math.floor(avgRating);
                const halfStar = (avgRating - fullStars) >= 0.5;
                const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);

                for (let i = 0; i < fullStars; i++) {
                    html += '<i class="fas fa-star filled"></i>';
                }
                if (halfStar) {
                    html += '<i class="fas fa-star-half-alt filled"></i>';
                }
                for (let i = 0; i < emptyStars; i++) {
                    html += '<i class="far fa-star"></i>';
                }

                if (averageRatingSpan) {
                    html += ' <span class="average-rating">' + avgRating.toFixed(1) + '/5</span>';
                }

                if (ratingsCountSpan) {
                    html += ' <span class="ratings-count">(' + totalRatings + ' rating' + (totalRatings !== 1 ? 's' : '') + ')</span>';
                }

                starsDisplay.innerHTML = html;
            }

            starButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const rating = this.dataset.rating;
                    const sellerId = {{ $user->id ?? 'null' }};
                    if (!sellerId) return;

                    starButtons.forEach(btn => btn.disabled = true);

                    fetch('{{ route("user.rate") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ rating: rating, seller_id: sellerId })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            // Fetch updated average rating and count
                            fetch(`/user/${sellerId}/average-rating`)
                                .then(res => res.json())
                                .then(avgData => renderStars(avgData.average_rating, avgData.total_ratings));
                        } else {
                            alert(data.message || 'Error submitting rating.');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Error submitting rating.');
                    })
                    .finally(() => {
                        starButtons.forEach(btn => btn.disabled = false);
                    });
                });
            });

            // Initial load
            const sellerId = {{ $user->id ?? 'null' }};
            if (sellerId) {
                fetch(`/user/${sellerId}/average-rating`)
                    .then(res => res.json())
                    .then(avgData => renderStars(avgData.average_rating, avgData.total_ratings));
            }
        });


    </script>
</body>
</html>