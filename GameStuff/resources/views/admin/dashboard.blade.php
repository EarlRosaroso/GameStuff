<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GameStuff - Admin Dashboard</title>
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
        .container {
            max-width: 1250px;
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

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 25px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            position: relative;
            overflow: visible; 
            z-index: 100;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
        }

        .welcome-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .welcome-message {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
        }

        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--accent);
            color: white;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        /* Header Controls */
        .header-controls {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Notification Container */
        .notification-container {
            position: relative;
        }

        .notification-btn {
            position: relative;
            width: 48px;
            height: 48px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 50%;
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .notification-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            color: var(--primary);
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            border: 2px solid var(--dark-bg);
        }

        .notification-dropdown {
            position: absolute;
            top: 60px;
            right: 0;
            width: 360px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            z-index: 1000; /* Increased from 100 to 1000 */
            overflow: hidden;
            display: none;
        }

        .notification-dropdown.show {
            display: block;
        }

        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 20px;
            border-bottom: 1px solid var(--border);
        }

        .notification-title {
            font-size: 1rem;
            color: var(--text-light);
            font-weight: 600;
        }

        .notification-link {
            color: var(--text-light);
            text-decoration: none;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            border: 1px solid transparent;
            font-weight: 600;
            position: relative;
        }

        .notification-link:hover {
            color: var(--primary);
            background: rgba(196, 43, 72, 0.1);
            border-color: var(--primary);
            transform: translateY(-1px);
        }

        .notification-link::after {
            content: "➔";
            font-size: 0.9rem;
            opacity: 0.7;
            transition: var(--transition);
        }

        .notification-link:hover::after {
            opacity: 1;
            transform: translateX(2px);
        }

        .mark-all-read {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            border: none;
            color: white;
            cursor: pointer;
            font-size: 0.8rem;
            transition: var(--transition);
            font-weight: 600;
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            box-shadow: 0 2px 8px rgba(92, 68, 169, 0.3);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .mark-all-read:hover {
            background: var(--accent-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.4);
        }

        .mark-all-read:disabled {
            background: var(--card-bg-light);
            color: var(--text-muted);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .notification-list {
            max-height: 320px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .notification-list::-webkit-scrollbar {
            width: 6px;
        }

        .notification-list::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        .notification-list::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 3px;
        }

        .notification-list::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
        }

        .notification-item {
            padding: 14px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            transition: var(--transition);
            position: relative;
        }

        .notification-item:hover {
            background: rgba(196, 43, 72, 0.05);
        }

        .notification-item > * {
            max-width: 100%;
            overflow: hidden;
        }

        .notification-type {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
            letter-spacing: 0.5px;
        }

        .notification-type.message {
            background: rgba(196, 43, 72, 0.15);
            color: var(--primary);
        }

        .notification-type.purchase {
            background: rgba(92, 68, 169, 0.15);
            color: var(--accent);
        }

        .notification-type.auction_bid,
        .notification-type.auction_outbid,
        .notification-type.auction_closed,
        .notification-type.auction_won,
        .notification-type.auction_lost,
        .notification-type.auction_end,
        .notification-type.auction_end_seller {
            background: rgba(255, 193, 7, 0.15);
            color: var(--warning);
        }

        /* Enhanced Notification Styles */
        .notification-content {
            font-size: 0.9rem;
            color: var(--text);
            line-height: 1.4;
            /* Limit text to 3 lines max */
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            max-height: 4.2em; /* 3 lines * 1.4 line-height */
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .notification-time {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .no-notifications {
            padding: 32px 20px;
            text-align: center;
            color: var(--text-muted);
        }

        .notif-link {
            text-decoration: none;
            color: inherit;
            display: block;
            width: 100%;
        }

        /* Logout Button - No Hover Effects */
        .logout-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px 25px;
            background: var(--danger);
            color: white;
            border: 1px solid var(--danger);
            border-radius: var(--radius);
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            text-decoration: none;
            transition: none !important;
        }

        .logout-btn:hover {
            transform: none !important;
            box-shadow: none !important;
            background: var(--danger) !important;
            border-color: var(--danger) !important;
        }

        /* Consolidated Action Buttons Section */
        .actions-section {
            margin-bottom: 30px;
        }

        .action-group {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .action-group::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
        }

        .group-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            color: var(--text-light);
            font-weight: 600;
            font-size: 1.3rem;
        }

        .group-header i {
            color: var(--primary);
            font-size: 1.4rem;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            width: 100%;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 18px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            position: relative;
            overflow: hidden;
            text-align: left;
            width: 100%;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .action-btn:hover {
            background: var(--card-bg-light);
            transform: translateY(-3px);
            box-shadow: var(--shadow);
            border-color: var(--primary);
        }

        .action-btn:hover::before {
            transform: scaleX(1);
        }

        .action-btn.primary {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .action-btn.primary:hover {
            background: var(--accent-dark);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .action-btn.danger {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .action-btn.danger:hover {
            background: #c82333;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(217, 83, 79, 0.4);
        }

        .action-btn.warning {
            background: var(--warning);
            color: #212529;
            border-color: var(--warning);
        }

        .action-btn.warning:hover {
            background: #e0a800;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(255, 193, 7, 0.4);
        }

        .action-btn .btn-icon {
            font-size: 1.3rem;
            width: 24px;
            text-align: center;
        }

        .action-btn .btn-text {
            flex: 1;
        }

        .btn-description {
            display: block;
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 4px;
            font-weight: 400;
        }

        /* Logout Modal Styles */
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

        .hidden {
            display: none !important;
        }

        /* Mobile responsive modals */
        @media (max-width: 768px) {
            .modal-content {
                padding: 28px;
            }

            .modal-buttons {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .modal-content {
                padding: 20px;
            }
        }

        /* Mobile Responsive Notification Dropdown */
        @media (max-width: 768px) {
            .notification-dropdown {
                position: fixed;
                top: 80px !important;
                right: 10px !important;
                left: 10px !important;
                width: calc(100vw - 20px) !important;
                max-width: calc(100vw - 20px) !important;
                max-height: 70vh;
                z-index: 1000;
            }

            .notification-list {
                max-height: 60vh;
            }

            .notification-content {
                -webkit-line-clamp: 2; /* Show only 2 lines on mobile */
                max-height: 2.8em; /* 2 lines * 1.4 line-height */
                font-size: 0.85rem;
            }

            .notification-item {
                padding: 12px 15px;
            }

            .notification-header {
                padding: 15px;
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }

            .notification-header .notification-title {
                width: 100%;
                text-align: center;
            }

            .mark-all-read {
                width: 100%;
                justify-content: center;
            }

            /* Adjust header for mobile */
            .header {
                position: relative;
                z-index: 100;
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .header-controls {
                position: static;
                justify-content: center;
                width: 100%;
            }

            .notification-container {
                position: static;
            }
        }

        @media (max-width: 480px) {
            .notification-dropdown {
                top: 70px !important;
                right: 5px !important;
                left: 5px !important;
                width: calc(100vw - 10px) !important;
            }

            .notification-content {
                -webkit-line-clamp: 2;
                font-size: 0.8rem;
            }

            .notification-type {
                font-size: 0.6rem;
            }

            .notification-time {
                font-size: 0.75rem;
            }

            .header-controls {
                flex-direction: column;
                width: 100%;
            }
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
            .header {
                flex-direction: column;
                gap: 20px;
            }
            
            .action-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }
            
            .welcome-message {
                font-size: 1.5rem;
            }
            
            .action-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .action-group {
                padding: 20px;
            }
            
            .action-btn {
                padding: 16px 18px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .container {
                padding: 0;
            }

            .header {
                padding: 20px;
            }
            
            .welcome-message {
                font-size: 1.3rem;
            }

            .action-btn {
                padding: 14px 16px;
                font-size: 0.9rem;
            }
            
            .action-group {
                padding: 16px;
            }
            
            .group-header {
                font-size: 1rem;
            }
            
            .logout-btn {
                padding: 12px 20px;
                font-size: 0.9rem;
            }
        }

        /* Scrollbar Styling */
        .notification-list::-webkit-scrollbar {
            width: 6px;
        }

        .notification-list::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        .notification-list::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 3px;
        }

        .notification-list::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
        }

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

    <!-- Main container -->
    <div class="container">
        <!-- Header Section -->
        <div class="header">
            <div class="welcome-section">
                <h1 class="welcome-message">
                    <i class="fas fa-shield-alt"></i> Welcome to GameStuff Admin Panel
                </h1>
                <div class="admin-badge">
                    <i class="fas fa-user-shield"></i>
                    Administrator: {{ auth()->user()->username }}
                </div>
            </div>

            <!-- Header Controls -->
            <div class="header-controls">
                <!-- Notification Container -->
                <div class="notification-container">
                    <button class="notification-btn" id="messagesDropdownBtn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge hidden" id="notif-count">0</span>
                    </button>
                    
                    <div class="notification-dropdown" id="notif-list">
                        <div class="notification-header">
                            <h3 class="notification-title">
                                <a href="{{ route('user.notifications') }}" class="notification-link" title="View all notifications">
                                    <i class="fas fa-bell"></i>
                                    Notifications
                                </a>
                            </h3>
                            <button class="mark-all-read" id="markAllRead" title="Mark all notifications as read">
                                <i class="fas fa-check-double"></i>
                                Mark all as read
                            </button>
                        </div>
                        <div class="notification-list">
                            <div class="text-center no-notifications">Loading notifications...</div>
                        </div>
                    </div>
                </div>

                <!-- Logout Button -->
                <button type="button" class="logout-btn" onclick="showLogoutModal()">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
        </div>

        <!-- Consolidated Action Buttons Section -->
        <div class="actions-section">
            <div class="action-group">
                <div class="group-header">
                    <i class="fas fa-cogs"></i>
                    Admin Management Panel
                </div>
                <div class="action-grid">
                    <!-- User Management -->
                    <button class="action-btn primary" onclick="window.location='{{ route('admin.accounts.index') }}'">
                        <i class="fas fa-users-cog btn-icon"></i>
                        <div class="btn-text">
                            User Accounts
                            <span class="btn-description">Manage all user accounts and permissions</span>
                        </div>
                    </button>
                    
                    <button class="action-btn primary" onclick="window.location='{{ route('admin.reports') }}'">
                        <i class="fas fa-flag btn-icon"></i>
                        <div class="btn-text">
                            User Reports
                            <span class="btn-description">Review and resolve user reports</span>
                        </div>
                    </button>

                    <!-- Financial Management -->
                    <button class="action-btn" onclick="window.location='{{ route('admin.user-transactions.index') }}'">
                        <i class="fas fa-history btn-icon"></i>
                        <div class="btn-text">
                            Transaction History
                            <span class="btn-description">View all user transactions</span>
                        </div>
                    </button>
                    
                    <button class="action-btn" onclick="window.location='{{ route('admin.view.topup.reports') }}'">
                        <i class="fas fa-arrow-up btn-icon"></i>
                        <div class="btn-text">
                            Top-Up History
                            <span class="btn-description">Review user top-up requests</span>
                        </div>
                    </button>
                    
                    <button class="action-btn" onclick="window.location='{{ route('admin.view.topup.stats') }}'">
                        <i class="fas fa-chart-bar btn-icon"></i>
                        <div class="btn-text">
                            Top-Up Statistics
                            <span class="btn-description">View top-up analytics and trends</span>
                        </div>
                    </button>
                    
                    <button class="action-btn" onclick="window.location='{{ route('admin.cashouts') }}'">
                        <i class="fas fa-arrow-down btn-icon"></i>
                        <div class="btn-text">
                            CashOut Management
                            <span class="btn-description">Manage user withdrawal requests</span>
                        </div>
                    </button>

                    <!-- Inventory Management -->
                    <button class="action-btn" onclick="window.location='{{ route('admin.bot.inventory') }}'">
                        <i class="fas fa-robot btn-icon"></i>
                        <div class="btn-text">
                            Bot Inventory
                            <span class="btn-description">Manage bot-held items</span>
                        </div>
                    </button>
                    
                    <button class="action-btn" onclick="window.location='{{ route('admin.gamestuff.inventory') }}'">
                        <i class="fas fa-user-tag btn-icon"></i>
                        <div class="btn-text">
                            User Listings
                            <span class="btn-description">Monitor user marketplace listings</span>
                        </div>
                    </button>

                    <!-- System Management -->
                    <button class="action-btn" onclick="window.location='{{ route('admin.system-announcements') }}'">
                        <i class="fas fa-bullhorn btn-icon"></i>
                        <div class="btn-text">
                            System Announcements
                            <span class="btn-description">Create and manage announcements</span>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Logout Confirmation Modal -->
    <div id="logoutModal" class="modal hidden">
        <div class="modal-content modal-warning">
            <button class="close-btn" onclick="closeLogoutModal()">
                <i class="fas fa-times"></i>
            </button>
            <div class="modal-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h3 class="modal-title">Confirm Logout</h3>
            <p>Are you sure you want to log out of your account?</p>
            <div class="modal-buttons">
                <button class="modal-btn primary" onclick="confirmLogout()">
                    <i class="fas fa-check"></i> Yes, Logout
                </button>
                <button class="modal-btn secondary" onclick="closeLogoutModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Logout Form (hidden) -->
    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
        @csrf
    </form>

<script src="{{ config('services.chat.url') }}/socket.io/socket.io.js"></script>
<x-chat-socket />
<script src="{{ asset('js/escape-html.js') }}"></script>
<script>
const socket = connectChat();

// --- REAL-TIME NOTIFICATIONS ---
socket.on('notification:new', (data) => {
    if (data.type !== 'user_report') return;
    console.log('🆕 New Report Notification:', data);

    const container = document.querySelector('#notif-list .notification-list');
    if (!container) return;

    // remove "No new notifications" if present
    if (container.children.length === 1 && container.children[0].textContent === 'Loading notifications...') {
        container.innerHTML = '';
    }

    const notifEl = document.createElement('div');
    notifEl.classList.add('notification-item');
    notifEl.style.cursor = 'pointer';
    notifEl.innerHTML = `
        <div class="notification-type">USER REPORT • NEW</div>
        <div class="notification-content">
            <strong>Report #${escapeHtml(data.report_id)}</strong><br>
            ${escapeHtml(data.reporter_name)} (UID ${escapeHtml(data.reporter_id)}) - ${escapeHtml(data.report_type)}
        </div>
        <div class="notification-time">Just now</div>
    `;
    notifEl.addEventListener('click', () => {
        if (data.report_link?.startsWith('/')) window.location.href = data.report_link;
    });

    container.prepend(notifEl);

    // Update badge count
    const countEl = document.getElementById('notif-count');
    const currentCount = parseInt(countEl.textContent) || 0;
    countEl.textContent = currentCount + 1;
    countEl.classList.remove('hidden');
});

// --- LOAD NOTIFICATIONS ---
async function loadNotifications() {
    try {
        const res = await fetch('/api/notifications', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });

        if (!res.ok) throw new Error('Failed to fetch notifications');

        const notifications = await res.json();
        const container = document.querySelector('#notif-list .notification-list');
        const countEl = document.getElementById('notif-count');
        const markAllReadBtn = document.getElementById('markAllRead');
        
        container.innerHTML = '';

        if (!notifications || notifications.length === 0) {
            container.innerHTML = '<div class="no-notifications">No notifications</div>';
            countEl.classList.add('hidden');
            markAllReadBtn.disabled = true;
            return;
        }

        let hasDisplayed = false;
        let unreadCount = 0;

        notifications.forEach(n => {
            if (n.type !== 'user_report') return;

            const notifEl = document.createElement('div');
            notifEl.classList.add('notification-item');
            if (!n.is_read) {
                notifEl.classList.add('unread');
                unreadCount++;
            }
            
            notifEl.innerHTML = `
                <div class="notification-type">USER REPORT • ${n.is_read ? 'READ' : 'NEW'}</div>
                <div class="notification-content">
                    <strong>Report #${escapeHtml(n.report_id)}</strong><br>
                    ${escapeHtml(n.reporter_name)} (UID ${escapeHtml(n.reporter_id)}) - ${escapeHtml(n.report_type)}
                </div>
                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
            `;
            
            if (n.report_link?.startsWith('/')) {
                notifEl.style.cursor = 'pointer';
                notifEl.addEventListener('click', () => window.location.href = n.report_link);
            }
            
            container.appendChild(notifEl);
            hasDisplayed = true;
        });

        if (!hasDisplayed) {
            container.innerHTML = '<div class="no-notifications">No notifications</div>';
            countEl.classList.add('hidden');
            markAllReadBtn.disabled = true;
        } else {
            countEl.textContent = unreadCount;
            countEl.classList.toggle('hidden', unreadCount === 0);
            markAllReadBtn.disabled = unreadCount === 0;
        }
    } catch (err) {
        console.error('Error loading notifications:', err);
        const container = document.querySelector('#notif-list .notification-list');
        container.innerHTML = '<div class="no-notifications">Error loading notifications</div>';
    }
}

// --- MARK ALL AS READ ---
async function markAllNotificationsAsRead() {
    try {
        const response = await fetch('/api/notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            credentials: 'same-origin'
        });

        const data = await response.json();
        if (data.success) {
            // Update UI
            const countEl = document.getElementById('notif-count');
            countEl.textContent = '0';
            countEl.classList.add('hidden');
            
            const markAllReadBtn = document.getElementById('markAllRead');
            markAllReadBtn.disabled = true;
            
            // Remove unread classes and update text
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
                const typeEl = item.querySelector('.notification-type');
                if (typeEl) {
                    typeEl.textContent = typeEl.textContent.replace('• NEW', '• READ');
                }
            });
        } else {
            alert('Failed to mark notifications as read.');
        }
    } catch (err) {
        console.error('❌ Request failed:', err);
        alert('An error occurred while marking as read.');
    }
}

// --- LOGOUT MODAL FUNCTIONS ---
function showLogoutModal() {
    const modal = document.getElementById('logoutModal');
    if (modal) {
        modal.classList.remove('hidden');
    }
}

function closeLogoutModal() {
    const modal = document.getElementById('logoutModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function confirmLogout() {
    const logoutForm = document.getElementById('logout-form');
    if (logoutForm) {
        logoutForm.submit();
    }
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('logoutModal');
    if (event.target === modal) {
        closeLogoutModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeLogoutModal();
    }
});

// --- NOTIFICATION DROPDOWN FUNCTIONALITY ---
const notificationBtn = document.getElementById('messagesDropdownBtn');
const notificationDropdown = document.getElementById('notif-list');
const markAllReadBtn = document.getElementById('markAllRead');

if (notificationBtn && notificationDropdown) {
    notificationBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        
        // Toggle notification dropdown
        notificationDropdown.classList.toggle('show');
        
        // Load notifications when dropdown is opened
        if (notificationDropdown.classList.contains('show')) {
            loadNotifications();
        }
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        const isNotificationBtn = notificationBtn.contains(e.target);
        const isInNotificationDropdown = notificationDropdown.contains(e.target);
        
        if (!isNotificationBtn && !isInNotificationDropdown) {
            notificationDropdown.classList.remove('show');
        }
    });
}

if (markAllReadBtn) {
    markAllReadBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        e.stopPropagation();
        await markAllNotificationsAsRead();
    });
}

// Helper function for time formatting
function formatTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);

    let interval = Math.floor(seconds / 31536000);
    if (interval >= 1) return interval + " year" + (interval > 1 ? "s" : "") + " ago";

    interval = Math.floor(seconds / 2592000);
    if (interval >= 1) return interval + " month" + (interval > 1 ? "s" : "") + " ago";

    interval = Math.floor(seconds / 86400);
    if (interval >= 1) return interval + " day" + (interval > 1 ? "s" : "") + " ago";

    interval = Math.floor(seconds / 3600);
    if (interval >= 1) return interval + " hour" + (interval > 1 ? "s" : "") + " ago";

    interval = Math.floor(seconds / 60);
    if (interval >= 1) return interval + " minute" + (interval > 1 ? "s" : "") + " ago";

    return "just now";
}

// --- INIT ---
document.addEventListener('DOMContentLoaded', () => {
    console.log('Admin dashboard loaded');
    
    const viewAllBtn = document.querySelector('.notification-link');
    if (viewAllBtn) {
        viewAllBtn.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = '/notifications';
        });
    }
});
</script>

</body>
</html>