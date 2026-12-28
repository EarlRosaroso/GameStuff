<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Top Up GSCoins - GameStuff</title>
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
            --success: #10b981;
            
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
            max-width: 1400px;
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
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .logo i {
            font-size: 2rem;
        }

        .user-controls {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-buttons {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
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

        .button-group {
            display: flex;
            gap: 12px;
        }

        .gs-coins-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .gs-coins-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .locked-gscoins-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-weight: 600;
            cursor: not-allowed;
            transition: var(--transition);
            opacity: 0.7;
            font-size: 0.9rem;
        }

        /* Enhanced Notification Styles - Copy from header component */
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
            z-index: 100;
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

        /* Enhanced notification link with arrow indicator */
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

            .user-controls {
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

            .user-controls {
                flex-direction: column;
                width: 100%;
            }
        }

        /* Profile Dropdown */
        .profile-container {
            position: relative;
        }

        .profile-circle {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid var(--accent);
            transition: var(--transition);
            flex-shrink: 0;
        }

        .profile-circle:hover {
            transform: scale(1.08);
            box-shadow: 0 0 16px rgba(92, 68, 169, 0.3);
        }

        .profile-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-dropdown {
            position: absolute;
            top: 75px;
            right: 0;
            width: 200px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            z-index: 100;
            overflow: hidden;
            display: none;
        }

        .profile-dropdown.show {
            display: block;
        }

        .profile-dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            color: var(--text-light);
            text-decoration: none;
            transition: var(--transition);
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
            cursor: pointer;
        }

        .profile-dropdown-item:last-child {
            border-bottom: none;
        }

        .profile-dropdown-item:hover {
            background: rgba(196, 43, 72, 0.1);
            color: var(--primary);
        }

        .profile-dropdown-item i {
            width: 18px;
            text-align: center;
        }

        /* Placeholder shown when user has no profile image */
        .profile-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(92,68,169,0.08), rgba(196,43,72,0.04));
            color: var(--text-light);
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50%;
        }

        .profile-placeholder i {
            font-size: 1.25rem;
            color: var(--text-muted);
        }

        /* MODAL STYLES - Exact copy from profile page */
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
            text-align: center;
        }

        .modal-header {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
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

        /* Top-up Container */
        .topup-container {
            max-width: 600px;
            margin: 0 auto;
            background: var(--card-bg);
            padding: 30px;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-lg);
        }

        /* Header Section */
        .header-section {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }

        .header-icon {
            width: 70px;
            height: 70px;
            border-radius: var(--radius);
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 28px;
            color: white;
            box-shadow: 0 4px 15px rgba(196, 43, 72, 0.4);
        }

        h1 {
            font-family: 'Torus', sans-serif;
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--text) 0%, var(--text-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 1rem;
        }

        .balance-amount i {
            font-size: 1.5rem;
            color: #fbbf24;
        }

        /* Options Grid */
        .options-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .option {
            background: var(--dark-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            transition: var(--transition);
            cursor: pointer;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .option:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .option.popular {
            border: 2px solid var(--warning);
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.1), transparent);
            grid-column: 1 / -1;
        }

        .popular-badge {
            position: absolute;
            top: -1px;
            right: -1px;
            background: var(--warning);
            color: var(--dark-bg);
            padding: 4px 12px;
            border-radius: 0 var(--radius) 0 var(--radius);
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .option-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            gap: 10px;
        }

        .coins-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-light);
        }

        .price {
            font-size: 1.1rem;
            font-weight: 600;
            color: #fbbf24;
            white-space: nowrap;
        }

        .option-description {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 15px;
            flex-grow: 1;
        }

        /* Buttons */
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .btn-secondary {
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Payment Modal Styles */
        .payment-modal .modal-content {
            text-align: left;
        }

        .payment-details {
            background: var(--dark-bg);
            border-radius: var(--radius-sm);
            padding: 20px;
            margin: 20px 0;
            border: 1px solid var(--border);
        }

        .payment-amount {
            font-size: 1.8rem;
            font-weight: bold;
            color: #fbbf24;
            margin-bottom: 5px;
            text-align: center;
        }

        .payment-coins {
            font-size: 1rem;
            color: var(--text-light);
            margin-bottom: 15px;
            text-align: center;
        }

        .payment-methods {
            margin: 20px 0;
        }

        .payment-method {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid var(--border);
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            margin-bottom: 10px;
        }

        .payment-method:hover {
            border-color: var(--primary);
        }

        .payment-method.selected {
            border-color: var(--primary);
            background: rgba(196, 43, 72, 0.05);
        }

        .method-logo {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            background: white;
            border-radius: var(--radius-sm);
            padding: 8px;
            border: 1px solid var(--border);
            flex-shrink: 0;
        }

        .method-logo img {
            height: 24px;
            width: auto;
            display: block;
            max-width: 100%;
        }

        .method-info {
            flex: 1;
            text-align: left;
        }

        .method-name {
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.95rem;
        }

        .method-description {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .method-check {
            color: var(--success);
            opacity: 0;
            transition: opacity 0.3s ease;
            font-size: 0.8rem; /* Reduced checkmark size */
            display: flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
        }

        .payment-method.selected .method-check {
            opacity: 1;
        }

        .gcash-instructions {
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            padding: 15px;
            margin-top: 15px;
            display: none;
        }

        .instruction-step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 10px;
            font-size: 0.85rem;
            color: var(--text-light);
            line-height: 1.5;
        }

        .instruction-step:last-child {
            margin-bottom: 0;
        }

        .step-number {
            background: var(--primary);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
            margin-right: 10px;
            flex-shrink: 0;
        }

        .agreement {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 20px 0;
            text-align: left;
        }

        .agreement input[type="checkbox"] {
            margin-top: 2px;
            accent-color: var(--primary);
            transform: scale(0.9); /* Smaller checkbox */
        }

        .agreement label {
            font-size: 0.85rem;
            color: var(--text-muted);
            line-height: 1.4;
        }

        .agreement a {
            color: var(--primary);
            text-decoration: none;
        }

        .agreement a:hover {
            text-decoration: underline;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .modal-actions .btn {
            flex: 1;
        }

        .success-animation {
            animation: successPulse 0.6s ease-out;
        }

        @keyframes successPulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
            100% {
                transform: scale(1);
            }
        }

        .loading-spinner {
            text-align: center;
            margin-bottom: 15px;
        }

        .loading-spinner i {
            font-size: 2.5rem;
            color: var(--primary);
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

        /* Responsive Design - FIXED MOBILE GAP */
        @media (max-width: 768px) {
            body {
                padding: 15px; /* Reduced from 20px and removed padding-top */
            }

            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
                margin-bottom: 30px; /* Reduced margin */
                padding: 15px 0; /* Reduced padding */
            }

            .user-controls {
                justify-content: center;
                width: 100%;
                flex-wrap: wrap;
                gap: 10px;
            }

            .nav-buttons {
                order: 1;
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }

            .button-group {
                order: 2;
                justify-content: center;
            }

            .notification-container {
                order: 3;
            }

            .profile-container {
                order: 4;
            }

            .topup-container {
                padding: 20px;
                max-width: 100%;
                margin-top: 0; /* Ensure no extra margin */
            }

            .modal-content {
                padding: 20px;
                max-width: 100%;
            }

            .options-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .option.popular {
                grid-column: 1;
            }

            h1 {
                font-size: 1.8rem;
            }

            .balance-amount {
                font-size: 1.6rem;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px; /* Even smaller padding for very small screens */
            }

            .topup-container {
                padding: 15px;
            }

            .nav-btn {
                padding: 10px 15px;
                font-size: 0.8rem;
            }

            .gs-coins-btn, .locked-gscoins-btn {
                padding: 10px 15px;
                font-size: 0.8rem;
            }

            .notification-btn {
                width: 42px;
                height: 42px;
                font-size: 1rem;
            }

            .header {
                margin-bottom: 20px; /* Further reduced margin */
                padding: 10px 0; /* Further reduced padding */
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

    <x-left-navigation />
    <!-- Main container -->
    <div class="container">
        <!-- Header Section -->
        <div class="header">
            <div class="logo-section">
                <a class="logo" href="{{ route('user.dashboard') }}">
                    <i class="fas fa-gamepad"></i>
                    <span>GameStuff</span>
                </a>
            </div>

            <div class="user-controls">
                <div class="nav-buttons">
                    <button class="nav-btn" onclick="window.location='{{ route('user.topup.history') }}'">
                        <i class="fas fa-history"></i>
                        Top Up History
                    </button>
                    <button class="nav-btn" onclick="window.location='{{ route('cashout.create') }}'">
                        <i class="fas fa-money-bill-wave"></i>
                        Request Cashout
                    </button>
                </div>
                
                <div class="button-group">
                    <button class="gs-coins-btn">
                        <i class="fas fa-coins"></i>
                        {{ number_format(auth()->user()->gs_coins ?? 0) }} GSCoins
                    </button>

                    <button class="locked-gscoins-btn" disabled title="Coins locked in active bids">
                        <i class="fas fa-lock"></i>
                        {{ number_format(auth()->user()->locked_gscoins ?? 0) }} Locked
                    </button>
                </div>

                <!-- Enhanced Notification Container -->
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

                <!-- Profile Circle with Dropdown -->
                <div class="profile-container">
                    <div class="profile-circle" id="profileDropdownBtn">
                        @if(auth()->user()->profile?->profile_picture)
                            <img 
                                src="{{ asset('storage/' . auth()->user()->profile->profile_picture) }}" 
                                alt="Profile"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="profile-placeholder" style="display: none;">
                                <i class="fas fa-user"></i>
                            </div>
                        @else
                            <div class="profile-placeholder">
                                <i class="fas fa-user"></i>
                            </div>
                        @endif
                    </div>
                    
                    <!-- Profile Dropdown Menu -->
                    <div class="profile-dropdown" id="profileDropdown">
                        <a href="{{ route('user.profile') }}" class="profile-dropdown-item">
                            <i class="fas fa-user"></i>
                            <span>View Profile</span>
                        </a>
                        <div class="profile-dropdown-item" id="profileLogoutBtn">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top-up Container -->
        <div class="topup-container">
            <!-- Header Section -->
            <div class="header-section">
                <div class="header-icon">
                    <i class="fas fa-coins"></i>
                </div>
                <h1>Top Up GSCoins</h1>
                <p class="subtitle">Add funds to your GameStuff wallet</p>
            </div>

            <!-- Top-up Options -->
            <div class="options-grid">
                <div class="option">
                    <div class="option-header">
                        <div class="coins-amount">100 GSCoins</div>
                        <div class="price">₱100.00</div>
                    </div>
                    <div class="option-description">Perfect for trying out new items</div>
                    <button class="btn btn-primary addFundsBtn" data-amount="100">
                        <i class="fas fa-plus"></i>
                        Add Funds
                    </button>
                </div>

                <div class="option">
                    <div class="option-header">
                        <div class="coins-amount">200 GSCoins</div>
                        <div class="price">₱200.00</div>
                    </div>
                    <div class="option-description">Great for regular traders</div>
                    <button class="btn btn-primary addFundsBtn" data-amount="200">
                        <i class="fas fa-plus"></i>
                        Add Funds
                    </button>
                </div>

                <div class="option popular">
                    <div class="popular-badge">Most Popular</div>
                    <div class="option-header">
                        <div class="coins-amount">500 GSCoins</div>
                        <div class="price">₱500.00</div>
                    </div>
                    <div class="option-description">Best value for serious collectors</div>
                    <button class="btn btn-primary addFundsBtn" data-amount="500">
                        <i class="fas fa-crown"></i>
                        Add Funds
                    </button>
                </div>

                <div class="option">
                    <div class="option-header">
                        <div class="coins-amount">1000 GSCoins</div>
                        <div class="price">₱1000.00</div>
                    </div>
                    <div class="option-description">Ultimate pack for power users</div>
                    <button class="btn btn-primary addFundsBtn" data-amount="1000">
                        <i class="fas fa-gem"></i>
                        Add Funds
                    </button>
                </div>
                <div class="option">
                    <div class="option-header">
                        <div class="coins-amount">2000 GSCoins</div>
                        <div class="price">₱2000.00</div>
                    </div>
                    <div class="option-description">For the ultimate GameStuff experience</div>
                    <button class="btn btn-primary addFundsBtn" data-amount="2000">
                        <i class="fas fa-bolt"></i>
                        Add Funds
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Logout Confirmation Modal - Exact copy from header component -->
    <div id="logoutModal" class="modal hidden">
        <div class="modal-content modal-warning">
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

    <!-- Payment Modal -->
    <div class="modal payment-modal hidden" id="paymentModal">
        <div class="modal-content">
            <button class="close-btn" onclick="closePaymentModal()">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="modal-header">
                <div class="modal-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h2>Confirm Payment</h2>
            </div>

            <div class="payment-details">
                <div class="payment-amount" id="paymentAmount"></div>
                <div class="payment-coins" id="paymentCoins"></div>
                
                <div class="payment-methods">
                    <div class="payment-method selected" data-method="gcash">
                        <div class="method-logo">
                            <img src="https://play-lh.googleusercontent.com/GsSKSqs3WfABJt2j2pQp5xS6_5QvjvjvLQ1H_9tK9y9y9y9y9y9y9y9y9y9y9y9y9" alt="GCash" 
                                onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjQiIGhlaWdodD0iMjQiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjI0IiBoZWlnaHQ9IjI0IiByeD0iNCIgZmlsbD0iIzAwN0JGRiIvPgo8dGV4dCB4PSI1MCIgeT0iMTYiIGZpbGw9IndoaXRlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTIiIHRleHQtYW5jaG9yPSJtaWRkbGUiPkdDQVNIPC90ZXh0Pgo8L3N2Zz4K'">
                        </div>
                        <div class="method-info">
                            <div class="method-name">GCash</div>
                            <div class="method-description">Pay with your GCash account</div>
                        </div>
                        <div class="method-check">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                </div>

                <div class="gcash-instructions" id="gcashInstructions">
                    <div class="instruction-step">
                        <span class="step-number">1</span>
                        <span>Click "Proceed to GCash" to be redirected to the GCash payment page</span>
                    </div>
                    <div class="instruction-step">
                        <span class="step-number">2</span>
                        <span>Complete the payment using your GCash app</span>
                    </div>
                    <div class="instruction-step">
                        <span class="step-number">3</span>
                        <span>Return to this page after successful payment</span>
                    </div>
                </div>
            </div>

            <div class="agreement">
                <input type="checkbox" id="agreement">
                <label for="agreement">
                    I agree to the <a href="#">Terms of Service</a> and understand that my GSCoins will be credited immediately after successful payment.
                </label>
            </div>

            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="closePaymentModal()">
                    <i class="fas fa-times"></i>
                    Cancel
                </button>
                <button class="btn btn-primary" id="proceedToPayment" disabled>
                    <i class="fas fa-external-link-alt" id="proceedIcon"></i>
                    <span id="proceedText">Proceed to GCash</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Loading Modal -->
    <div class="modal hidden" id="loadingModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="loading-spinner">
                    <i class="fas fa-spinner fa-spin"></i>
                </div>
                <h2>Processing Payment</h2>
                <p>Please wait while we prepare your payment...</p>
            </div>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div class="modal hidden" id="receiptModal">
        <div class="modal-content success-animation">
            <button class="close-btn" onclick="closeReceiptModal()">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="modal-header">
                <div class="modal-icon" style="background: linear-gradient(135deg, var(--success), #059669);">
                    <i class="fas fa-check"></i>
                </div>
                <h2>Payment Successful! 🎉</h2>
                <p>Your GSCoins have been added to your account</p>
            </div>

            <div class="payment-details">
                <div class="payment-amount" id="receiptAmount"></div>
                <div class="payment-coins" id="receiptCoins"></div>
                
                <div style="margin-top: 1rem; padding: 1rem; background: rgba(16, 185, 129, 0.1); border-radius: 8px;">
                    <i class="fas fa-envelope" style="color: var(--success);"></i>
                    <span style="color: var(--success); font-weight: 600;">Receipt sent to your email</span>
                </div>
            </div>

            <div class="modal-actions">
                <button class="btn btn-primary" onclick="closeReceiptModal()">
                    <i class="fas fa-thumbs-up"></i>
                    Awesome!
                </button>
            </div>
        </div>
        <input type="hidden" id="userEmail" value="{{ auth()->user()->email }}">
    </div>
    
    <script src="https://cdn.socket.io/4.7.2/socket.io.min.js"></script>
    <script src="{{ asset('js/escape-html.js') }}"></script>
    <script>
        // ===== NOTIFICATION FUNCTIONS =====
        const bladeUser = @json(auth()->user());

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

        // Load notifications function
        async function loadNotifications() {
            const listEl = document.querySelector('#notif-list .notification-list');
            const countEl = document.getElementById('notif-count');
            const markAllReadBtn = document.getElementById('markAllRead');

            if (!listEl || !countEl || !markAllReadBtn) return;

            try {
                console.log('🔔 Loading notifications from API...');
                
                // Show loading state
                listEl.innerHTML = '<div class="text-center no-notifications">Loading notifications...</div>';
                markAllReadBtn.disabled = true;
                
                // Use API route
                const res = await fetch('/api/notifications');
                console.log('🔔 Response status:', res.status, res.statusText);
                
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                
                const data = await res.json();
                console.log('🔔 Successfully loaded notifications:', data.length);
                
                if (!Array.isArray(data)) {
                    throw new Error('Invalid response format');
                }
                
                // Process notifications
                listEl.innerHTML = '';

                // All notifications from API are unread (since we only fetch unread ones)
                const unreadNotifications = data;
                const totalNotifications = data.length;
                
                // Update badge with unread count
                countEl.textContent = unreadNotifications.length;
                countEl.classList.toggle('hidden', unreadNotifications.length === 0);

                // Enable/disable mark all as read button
                markAllReadBtn.disabled = unreadNotifications.length === 0;

                if (totalNotifications === 0) {
                    listEl.innerHTML = '<div class="no-notifications">No notifications</div>';
                    return;
                }

                // Show all notifications in dropdown (all are unread)
                const notificationsToShow = data.slice(0, 20); // Show first 20 notifications

                for (const n of notificationsToShow) {
                    const notificationItem = document.createElement('div');
                    notificationItem.className = 'notification-item unread';
                    let content = '';

                    // Values come from users: these two return them ready for HTML and for URLs
                    const getValue = (key, fallback = 'Unknown') => escapeHtml(n[key] ?? fallback);
                    const getId = (key) => n[key] == null ? '#' : encodeURIComponent(n[key]);

                    if (n.type === 'message') {
                        const username = getValue('from_username');
                        const message = getValue('message');
                        const link = `/user/${getId('from_user_id')}/message`;

                        content = `
                            <a href="${link}" class="notif-link" data-user="${getId('from_user_id')}" data-type="message" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type message">MESSAGE • NEW</div>
                                <div class="notification-content">
                                    ${username}: "${message}"
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'purchase') {
                        const itemName = getValue('item_name');
                        const buyerUsername = getValue('buyer_username');
                        const price = getValue('price', 0);
                        const message = n.message == null ? `Your item "${itemName}" has been purchased by ${buyerUsername} for ${price} GSCoins.` : getValue('message');

                        content = `
                            <a href="/market-history" class="notif-link" data-type="purchase" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type purchase">PURCHASE • NEW</div>
                                <div class="notification-content">
                                    ${message}
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'auction_bid') {
                        const bidder = getValue('bidder', 'Someone');
                        const amount = getValue('amount', 0);
                        const item = getValue('item', 'an item');
                        const appid = getId('appid');
                        const classid = getId('classid');
                        const instanceid = getId('instanceid');
                        const assetid = getId('steam_asset_id');

                        content = `
                            <a href="/auction-item/${appid}/${classid}/${instanceid}/${assetid}" class="notif-link" data-type="auction_bid" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type auction_bid">AUCTION BID • NEW</div>
                                <div class="notification-content">
                                    ${bidder} placed a bid of ${amount} GSCoins on "${item}".
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'auction_outbid') {
                        const item = getValue('item', 'an item');
                        const newBidder = getValue('new_bidder', 'Someone');
                        const newAmount = getValue('new_amount', 0);
                        const prevAmount = getValue('prev_amount', 0);
                        const appid = getId('appid');
                        const classid = getId('classid');
                        const instanceid = getId('instanceid');
                        const assetid = getId('steam_asset_id');

                        content = `
                            <a href="/auction-item/${appid}/${classid}/${instanceid}/${assetid}" class="notif-link" data-type="auction_outbid" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type auction_outbid">OUTBID • NEW</div>
                                <div class="notification-content">
                                    You were outbid on "${item}". Previous bid: ${prevAmount} GSCoins. New bid: ${newBidder} with ${newAmount} GSCoins.
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'auction_closed') {
                        const winner = getValue('winner', 'someone');
                        const amount = getValue('amount', 0);
                        const item = getValue('item', 'an item');
                        const itemId = getId('item_id');

                        content = `
                            <a href="/auction/${itemId}" class="notif-link" data-type="auction_closed" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type auction_closed">AUCTION CLOSED • NEW</div>
                                <div class="notification-content">
                                    Your auction "${item}" was won by ${winner} for ${amount} GSCoins.
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'auction_won') {
                        const seller = getValue('seller', 'someone');
                        const amount = getValue('amount', 0);
                        const item = getValue('item', 'an item');
                        const itemId = getId('item_id');

                        content = `
                            <a href="/auction/${itemId}/receive" class="notif-link" data-type="auction_won" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type auction_won">AUCTION WON • NEW</div>
                                <div class="notification-content">
                                    You won the auction "${item}" from ${seller} for ${amount} GSCoins.
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'auction_lost') {
                        const winner = getValue('winner', 'someone');
                        const amount = getValue('amount', 0);
                        const item = getValue('item', 'an item');
                        const itemId = getId('item_id');

                        content = `
                            <a href="/auction/${itemId}" class="notif-link" data-type="auction_lost" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type auction_lost">AUCTION LOST • NEW</div>
                                <div class="notification-content">
                                    You lost the auction "${item}". Final winning bid: ${amount} GSCoins by ${winner}.
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'auction_end') {
                        const winner = getValue('winner', 'someone');
                        const amount = getValue('amount', 0);
                        const item = getValue('item', 'an item');
                        const itemId = getId('item_id');

                        content = `
                            <a href="/auction/${itemId}" class="notif-link" data-type="auction_end" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type auction_end">AUCTION ENDED • NEW</div>
                                <div class="notification-content">
                                    Auction for "${item}" has ended. Winner: ${winner} (${amount} GSCoins).
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'auction_end_seller') {
                        const winner = getValue('winner', 'someone');
                        const amount = getValue('amount', 0);
                        const item = getValue('item', 'an item');
                        const itemId = getId('item_id');

                        content = `
                            <a href="/auction/${itemId}" class="notif-link" data-type="auction_end_seller" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type auction_end_seller">AUCTION ENDED • NEW</div>
                                <div class="notification-content">
                                    Auction for "${item}" has ended. Winner: ${winner} (${amount} GSCoins).
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'auction_purchase') {
                        const buyer = getValue('winner', 'someone');
                        const amount = getValue('amount', 0);
                        const item = getValue('item', 'an item');
                        const message = n.message == null ? `Your auction item "${item}" was purchased by ${buyer} for ${amount} GSCoins.` : getValue('message');

                        content = `
                            <a href="/auction/${getId('item_id')}" class="notif-link" data-type="auction_purchase" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type auction_purchase">AUCTION PURCHASED • NEW</div>
                                <div class="notification-content">
                                    ${message}
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else if (n.type === 'system') {
                        const message = getValue('message', 'System announcement.');

                        content = `
                            <a href="#" class="notif-link" data-type="system" style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type system">SYSTEM • ANNOUNCEMENT</div>
                                <div class="notification-content">
                                    ${message}
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </a>
                        `;
                    } else {
                        const message = getValue('message', 'Notification');
                        content = `
                            <div style="text-decoration: none; color: inherit; display: block;">
                                <div class="notification-type">NOTIFICATION • NEW</div>
                                <div class="notification-content">
                                    ${message}
                                </div>
                                <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                            </div>
                        `;
                    }

                    notificationItem.innerHTML = content;
                    listEl.appendChild(notificationItem);
                }

            } catch (error) {
                console.error('❌ Error loading notifications:', error);
                
                // Show user-friendly error message
                listEl.innerHTML = `
                    <div class="no-notifications error-state">
                        <i class="fas fa-exclamation-triangle" style="color: #ff6b6b; margin-bottom: 8px;"></i>
                        <div>Failed to load notifications</div>
                        <small style="color: #999; margin-top: 4px;">Please try again later</small>
                    </div>
                `;
                
                // Reset badge count on error
                countEl.textContent = '0';
                countEl.classList.add('hidden');
                markAllReadBtn.disabled = true;
            }
        }

        // Enhanced Mark All as Read with error handling and visual feedback
        async function markAllNotificationsAsRead() {
            const markAllReadBtn = document.getElementById('markAllRead');
            const countEl = document.getElementById('notif-count');
            
            if (!markAllReadBtn || markAllReadBtn.disabled) return;

            try {
                console.log('📝 Marking all notifications as read...');
                
                // Show loading state
                const originalText = markAllReadBtn.innerHTML;
                markAllReadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Marking...';
                markAllReadBtn.disabled = true;
                
                // Use API route
                const res = await fetch('/api/notifications/mark-all-read', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    }
                });
                
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                
                const result = await res.json();
                console.log('✅ Mark all read result:', result);
                
                // Show success feedback
                markAllReadBtn.innerHTML = '<i class="fas fa-check"></i> All marked read!';
                markAllReadBtn.style.background = 'var(--primary)';
                
                // Update badge count
                countEl.textContent = '0';
                countEl.classList.add('hidden');
                
                // Clear notification list
                const listEl = document.querySelector('#notif-list .notification-list');
                if (listEl) {
                    listEl.innerHTML = '<div class="no-notifications">All notifications marked as read</div>';
                }
                
                // Reset button after delay
                setTimeout(() => {
                    markAllReadBtn.innerHTML = originalText;
                    markAllReadBtn.style.background = '';
                    markAllReadBtn.disabled = true;
                }, 2000);
                
            } catch (error) {
                console.error('❌ Error marking notifications as read:', error);
                
                // Show error feedback
                markAllReadBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Failed!';
                markAllReadBtn.style.background = 'var(--danger)';
                
                // Reset button after delay
                setTimeout(() => {
                    markAllReadBtn.innerHTML = '<i class="fas fa-check-double"></i> Mark all as read';
                    markAllReadBtn.style.background = '';
                    markAllReadBtn.disabled = false;
                }, 2000);
            }
        }

        // Load notifications with retry mechanism
        function loadNotificationsWithRetry() {
            let retryCount = 0;
            const maxRetries = 3;
            
            function attemptLoad() {
                loadNotifications().catch(error => {
                    retryCount++;
                    if (retryCount < maxRetries) {
                        console.log(`🔄 Retrying notifications load (${retryCount}/${maxRetries})...`);
                        setTimeout(attemptLoad, 2000 * retryCount); // Exponential backoff
                    }
                });
            }
            
            attemptLoad();
        }

        // ===== LOGOUT MODAL FUNCTIONS =====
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

        // ===== PAYMENT FUNCTIONALITY =====
        document.addEventListener("DOMContentLoaded", () => {
            // Payment functionality variables
            const addFundsBtns = document.querySelectorAll(".addFundsBtn");
            const paymentModal = document.getElementById("paymentModal");
            const loadingModal = document.getElementById("loadingModal");
            const receiptModal = document.getElementById("receiptModal");
            const logoutModal = document.getElementById("logoutModal");
            const proceedBtn = document.getElementById("proceedToPayment");
            const agreementCheckbox = document.getElementById("agreement");
            let selectedAmount = null;
            let selectedCoins = null;
            let selectedPaymentMethod = 'gcash';

            // Payment method selection
            document.querySelectorAll('.payment-method').forEach(m => {
                m.addEventListener('click', function() {
                    document.querySelectorAll('.payment-method').forEach(x => x.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedPaymentMethod = this.dataset.method;
                    document.getElementById('gcashInstructions').style.display = selectedPaymentMethod === 'gcash' ? 'block' : 'none';
                });
            });

            // Open payment modal
            addFundsBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    selectedAmount = parseInt(btn.dataset.amount);
                    selectedCoins = selectedAmount;

                    if (!selectedAmount) return;

                    document.getElementById('paymentAmount').textContent = `₱${selectedAmount}.00`;
                    document.getElementById('paymentCoins').textContent = `${selectedCoins} GSCoins`;

                    agreementCheckbox.checked = false;
                    proceedBtn.disabled = true;
                    document.getElementById('gcashInstructions').style.display = 'block';
                    paymentModal.classList.remove('hidden');
                });
            });

            // Agreement checkbox
            agreementCheckbox.addEventListener('change', () => {
                proceedBtn.disabled = !agreementCheckbox.checked;
            });

            // Proceed to payment
            proceedBtn.addEventListener('click', async () => {
                if (!selectedAmount || !selectedPaymentMethod) return;

                try {
                    loadingModal.classList.remove('hidden');
                    proceedBtn.disabled = true;
                    proceedBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

                    const res = await fetch("/topup/create-payment", {
                        method: "POST",
                        headers: {
                            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content"),
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify({
                            amount: selectedAmount,
                            payment_method: selectedPaymentMethod
                        })
                    });

                    const data = await res.json();

                    if (data.success && data.redirect_url) {
                        sessionStorage.setItem('current_top_up_id', data.top_up_id);
                        window.location.href = data.redirect_url;
                    } else {
                        throw new Error(data.message || "Failed to create payment");
                    }
                } catch (err) {
                    alert("Payment failed: " + err.message);
                    console.error(err);
                    
                    proceedBtn.disabled = false;
                    proceedBtn.innerHTML = '<i class="fas fa-external-link-alt"></i> Proceed to GCash';
                } finally {
                    loadingModal.classList.add('hidden');
                }
            });

            // Check for successful payment on page load
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('payment') === 'success') {
                showReceiptModal();
            }

            // ===== MODAL FUNCTIONS =====
            window.closePaymentModal = function() { 
                paymentModal.classList.add('hidden'); 
            }
            
            window.closeReceiptModal = function() { 
                receiptModal.classList.add('hidden');
                updateUserBalance();
            }

            window.showReceiptModal = function() {
                receiptModal.classList.remove('hidden');
            }

            // ===== PROFILE DROPDOWN FUNCTIONALITY =====
            const profileDropdownBtn = document.getElementById('profileDropdownBtn');
            const profileDropdown = document.getElementById('profileDropdown');
            const profileLogoutBtn = document.getElementById('profileLogoutBtn');

            if (profileDropdownBtn && profileDropdown) {
                profileDropdownBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    profileDropdown.classList.toggle('show');
                    
                    // Close notification dropdown
                    const notificationDropdown = document.getElementById('notif-list');
                    if (notificationDropdown) {
                        notificationDropdown.classList.remove('show');
                    }
                });

                // Close dropdown when clicking outside
                document.addEventListener('click', (e) => {
                    if (!profileDropdown.contains(e.target) && !profileDropdownBtn.contains(e.target)) {
                        profileDropdown.classList.remove('show');
                    }
                });
            }

            // Logout functionality from profile dropdown
            if (profileLogoutBtn) {
                profileLogoutBtn.addEventListener('click', () => {
                    showLogoutModal();
                });
            }

            // ===== NOTIFICATION DROPDOWN FUNCTIONALITY =====
            const notificationBtn = document.getElementById('messagesDropdownBtn');
            const notificationDropdown = document.getElementById('notif-list');
            const markAllReadBtn = document.getElementById('markAllRead');

            if (notificationBtn && notificationDropdown) {
                notificationBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    
                    // Close profile dropdown if open
                    if (profileDropdown) profileDropdown.classList.remove('show');
                    
                    // Toggle notification dropdown
                    notificationDropdown.classList.toggle('show');
                    
                    // Load notifications when dropdown is opened
                    if (notificationDropdown.classList.contains('show')) {
                        loadNotificationsWithRetry();
                    }
                });

                // Enhanced click outside handler for mobile
                document.addEventListener('click', (e) => {
                    const isNotificationBtn = notificationBtn.contains(e.target);
                    const isInNotificationDropdown = notificationDropdown.contains(e.target);
                    const isProfileBtn = profileDropdownBtn?.contains(e.target);
                    const isInProfileDropdown = profileDropdown?.contains(e.target);
                    
                    if (!isNotificationBtn && !isInNotificationDropdown) {
                        notificationDropdown.classList.remove('show');
                    }
                    if (!isProfileBtn && !isInProfileDropdown && profileDropdown) {
                        profileDropdown.classList.remove('show');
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

            // Add touch event support for mobile
            document.addEventListener('touchstart', function(e) {
                // Close dropdowns when tapping outside on mobile
                if (window.innerWidth <= 768) {
                    const isNotificationBtn = notificationBtn.contains(e.target);
                    const isInNotificationDropdown = notificationDropdown.contains(e.target);
                    const isProfileBtn = profileDropdownBtn?.contains(e.target);
                    const isInProfileDropdown = profileDropdown?.contains(e.target);
                    
                    if (!isNotificationBtn && !isInNotificationDropdown) {
                        notificationDropdown.classList.remove('show');
                    }
                    
                    if (!isProfileBtn && !isInProfileDropdown && profileDropdown) {
                        profileDropdown.classList.remove('show');
                    }
                }
            });

            // Handle window resize and close dropdowns on mobile
            function handleMobileResponsive() {
                // Close dropdowns when window is resized to mobile
                if (window.innerWidth <= 768) {
                    const dropdowns = document.querySelectorAll('.notification-dropdown.show, .profile-dropdown.show');
                    dropdowns.forEach(dropdown => {
                        dropdown.classList.remove('show');
                    });
                }
            }

            // Add resize event listener
            window.addEventListener('resize', handleMobileResponsive);

            // ===== MODAL EVENT LISTENERS =====
            document.addEventListener('keydown', e => { 
                if (e.key === 'Escape') {
                    closePaymentModal();
                    closeReceiptModal();
                    closeLogoutModal();
                    loadingModal.classList.add('hidden');
                }
            });
            
            [paymentModal, receiptModal, loadingModal, logoutModal].forEach(modal => {
                if (modal) {
                    modal.addEventListener('click', e => { 
                        if (e.target === modal) {
                            if (modal.id === 'logoutModal') {
                                closeLogoutModal();
                            } else if (modal.id === 'paymentModal') {
                                closePaymentModal();
                            } else if (modal.id === 'receiptModal') {
                                closeReceiptModal();
                            } else {
                                modal.classList.add('hidden');
                            }
                        }
                    });
                }
            });

            // Close button event listeners
            const closeButtons = document.querySelectorAll('.close-btn');
            closeButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    const modal = this.closest('.modal');
                    if (modal) {
                        if (modal.id === 'logoutModal') {
                            closeLogoutModal();
                        } else if (modal.id === 'paymentModal') {
                            closePaymentModal();
                        } else if (modal.id === 'receiptModal') {
                            closeReceiptModal();
                        } else {
                            modal.classList.add('hidden');
                        }
                    }
                });
            });

            // ===== INITIAL LOAD =====
            // Load notifications on page load
            loadNotificationsWithRetry();
        });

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

        // Update user balance
        async function updateUserBalance() {
            try {
                const res = await fetch('/user/balance');
                const data = await res.json();
                if (data.success) {
                    document.getElementById('userBalance').textContent = data.balance.toLocaleString();
                }
            } catch (err) {
                console.error('Failed to update balance:', err);
            }
        }
    </script>
</body>
</html>