<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $item->name ?? 'Unknown Item' }} - GameStuff</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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

        /* Back to Dashboard Button Styles */
        .item-btn.secondary.nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            margin-top: 15px;
        }

        .item-btn.secondary.nav-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        /* Main layout container */
        .item-page-wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            gap: 20px;
        }

        /* Page Wrapper Container */
        .item-page-wrapper-container {
            width: 100%;
            max-width: 1300px;
            margin: 0 auto;
        }

        /* Content area that gets centered */
        .item-content-center {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            flex: 1;
            width: 100%;
        }

        /* Animated background elements */
        .item-bg-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .item-bg-element {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(196, 43, 72, 0.1) 0%, rgba(196, 43, 72, 0) 70%);
            animation: item-float 15s infinite linear;
        }

        .item-bg-element:nth-child(1) {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .item-bg-element:nth-child(2) {
            width: 150px;
            height: 150px;
            top: 70%;
            left: 80%;
            animation-delay: -5s;
        }

        .item-bg-element:nth-child(3) {
            width: 100px;
            height: 100px;
            top: 40%;
            left: 85%;
            animation-delay: -10s;
        }

        @keyframes item-float {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        .item-container {
            background-color: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            width: 100%;
            max-width: 900px;
            overflow: hidden;
            position: relative;
            border: 1px solid var(--border);
            animation: item-slideUp 0.6s ease;
        }

        @keyframes item-slideUp {
            from { 
                opacity: 0;
                transform: translateY(30px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header */
        .item-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 30px 20px;
            text-align: center;
            position: relative;
        }

        .item-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,100 L100,0 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .item-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .item-logo-icon {
            font-size: 32px;
            margin-right: 10px;
            color: white;
        }

        .item-logo-text {
            font-size: 28px;
            font-weight: bold;
            color: white;
            font-family: 'Torus', sans-serif;
        }

        .item-name {
            color: white;
            font-size: 28px;
            font-weight: 600;
            margin: 0;
            position: relative;
        }

        .item-game {
            color: rgba(255, 255, 255, 0.85);
            font-size: 16px;
            margin-top: 8px;
            position: relative;
        }

        /* Content Grid */
        .item-content {
            padding: 30px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        /* Left Column */
        .item-left-column {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .item-image-container {
            width: 100%;
        }

        .item-image-frame {
            position: relative;
            border-radius: var(--radius);
            overflow: hidden;
        }

        .item-image {
            width: 100%;
            height: auto;
            border-radius: var(--radius);
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            transition: var(--transition);
        }

        .item-image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: var(--transition);
        }

        .item-image-frame:hover .item-image-overlay {
            opacity: 1;
        }

        .item-overlay-btn {
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            color: var(--dark-bg);
        }

        .item-overlay-btn:hover {
            background: white;
            transform: scale(1.1);
        }

        .item-seller-info-container {
            width: 100%;
        }

        .item-detail-group {
            background: var(--card-bg-light);
            padding: 20px;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            transition: var(--transition);
        }

        .item-detail-group:hover {
            border-color: var(--primary);
        }

        .item-detail-title {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }

        .item-detail-value {
            font-size: 16px;
            color: var(--text-light);
            font-weight: 500;
        }

        .item-seller-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .item-seller-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .item-avatar-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .item-avatar-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--primary);
            color: white;
            font-weight: 600;
            font-size: 18px;
        }

        .item-seller-details {
            flex: 1;
            text-align: left;
        }

        .item-seller-name {
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--text);
        }

        .item-seller-rating {
            font-size: 12px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .item-stars-display {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-bottom: 8px;
        }

        .item-stars-display i {
            font-size: 14px;
        }

        .item-stars-display .filled {
            color: #ffc107;
        }

        .item-rating-info {
            margin-left: 8px;
            font-size: 12px;
            color: var(--text-light);
        }

        .item-average-rating {
            font-weight: 600;
            color: var(--text);
        }

        .item-ratings-count {
            color: var(--text-muted);
        }

        .item-stars-buttons {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .item-stars-buttons label {
            display: block;
            font-size: 11px;
            color: var(--text-muted);
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .item-star-buttons-container {
            display: flex;
            gap: 2px;
        }

        .item-rate-star {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text-muted);
            padding: 4px 6px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: var(--transition);
            flex: 1;
        }

        .item-rate-star:hover {
            background: rgba(255, 193, 7, 0.1);
            color: #ffc107;
            border-color: #ffc107;
        }

        .item-rate-star:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Right Column - Details */
        .item-details {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .item-price-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--accent);
            letter-spacing: -0.5px;
        }

        .item-rarity-value {
            display: inline-block;
            padding: 6px 14px;
            background: rgba(92, 68, 169, 0.15);
            color: var(--accent);
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid rgba(92, 68, 169, 0.3);
        }

        .item-tags-container {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .item-tag {
            background: rgba(196, 43, 72, 0.1);
            color: var(--primary);
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 12px;
            border: 1px solid rgba(196, 43, 72, 0.2);
        }

        .item-no-tags {
            color: var(--text-muted);
            font-style: italic;
        }

        .item-lore-text {
            font-style: italic;
            line-height: 1.7;
            color: var(--text-light);
        }

        /* Purchase Section */
        .item-purchase-section {
            background: var(--card-bg-light);
            padding: 30px;
            border-top: 1px solid var(--border);
        }

        /* Improved Buy Button Styles */
        .item-buy-btn {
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
            position: relative;
            overflow: hidden;
        }

        .item-buy-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .item-buy-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(92, 68, 169, 0.4);
            background: linear-gradient(135deg, var(--accent) 0%, #5a3fa8 50%, var(--accent-dark) 100%);
        }

        .item-buy-btn:hover:not(:disabled)::before {
            left: 100%;
        }

        .item-buy-btn:active:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(92, 68, 169, 0.4);
        }

        .item-buy-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
            box-shadow: 0 2px 8px rgba(92, 68, 169, 0.2);
        }

        .item-buy-btn:disabled:hover {
            transform: none;
            box-shadow: 0 2px 8px rgba(92, 68, 169, 0.2);
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        }

        .item-buy-btn.trading {
            background: linear-gradient(135deg, var(--warning) 0%, #ff8800 100%);
        }

        /* Guest Login Prompt */
        .item-guest-login-prompt {
            background: linear-gradient(135deg, rgba(196, 43, 72, 0.08), rgba(92, 68, 169, 0.08));
            border: 1px solid var(--primary);
            border-radius: var(--radius);
            padding: 30px;
            text-align: center;
        }

        .item-guest-login-prompt h3 {
            color: var(--primary);
            margin-bottom: 12px;
            font-size: 20px;
            font-weight: 600;
        }

        .item-guest-login-prompt p {
            color: var(--text-light);
            margin-bottom: 20px;
            font-size: 14px;
        }

        .item-auth-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .item-login-btn, .item-register-btn {
            padding: 12px 24px;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .item-login-btn {
            background: var(--primary);
            color: white;
        }

        .item-login-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .item-register-btn {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .item-register-btn:hover {
            background: rgba(196, 43, 72, 0.1);
            transform: translateY(-2px);
        }

        /* Error States */
        .item-error-message {
            background: rgba(217, 83, 79, 0.1);
            border-left: 4px solid var(--danger);
            padding: 12px 15px;
            border-radius: 4px;
            font-size: 14px;
            animation: item-shake 0.5s ease;
            text-align: center;
        }

        .item-error-message ul {
            margin: 5px 0 0 0;
            padding-left: 20px;
        }

        .item-success-message {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid var(--secondary);
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
        }

        @keyframes item-shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .item-insufficient-funds {
            background: rgba(255, 165, 0, 0.08);
            border: 1px solid var(--warning);
            border-radius: var(--radius);
            padding: 15px;
            text-align: center;
            color: var(--warning);
            margin-top: 15px;
            font-size: 14px;
        }

        /* Back Link */
        .item-back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--card-bg-light);
            color: var(--text);
            text-decoration: none;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            transition: var(--transition);
            margin-top: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .item-back-link:hover {
            background: var(--card-bg);
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        /* Funding Options */
        .item-funding-options {
            margin-top: 12px;
        }

        .item-funding-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: var(--radius);
            font-size: 14px;
            transition: var(--transition);
            margin-top: 8px;
        }

        .item-funding-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* Modals */
        .item-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        }

        .item-modal-content {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 40px;
            max-width: 450px;
            width: 90%;
            text-align: center;
            box-shadow: var(--shadow-lg);
            animation: item-slideUp 0.3s ease;
        }

        .item-modal-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }

        .item-modal-success .item-modal-icon {
            color: var(--accent);
        }
        .item-modal-error .item-modal-icon {
            color: var(--danger);
        }
        .item-modal-info .item-modal-icon {
            color: var(--primary);
        }
        .item-modal-warning .item-modal-icon {
            color: var(--warning);
        }

        .item-modal h3 {
            color: white;
            margin-bottom: 15px;
            font-size: 24px;
            font-weight: 600;
        }

        .item-modal p {
            color: var(--text-light);
            margin-bottom: 25px;
            line-height: 1.6;
            font-size: 14px;
        }

        .item-modal-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .item-modal-btn {
            padding: 12px 24px;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 14px;
        }

        .item-modal-btn.primary {
            background: var(--primary);
            color: white;
        }

        .item-modal-btn.primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .item-modal-btn.secondary {
            background: transparent;
            color: var(--text);
            border: 1px solid var(--border);
        }

        .item-modal-btn.secondary:hover {
            background: var(--card-bg-light);
            border-color: var(--text-light);
        }

        .item-countdown {
            font-weight: 700;
            color: var(--accent);
        }

        .item-hidden {
            display: none !important;
        }

        /* Image Zoom Modal */
        .item-image-zoom-content {
            max-width: 90%;
            max-height: 90%;
            padding: 0;
            background: transparent;
            border: none;
            box-shadow: none;
            position: relative;
        }

        .item-close-zoom {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.7);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
            z-index: 10;
            transition: var(--transition);
        }

        .item-close-zoom:hover {
            background: rgba(0, 0, 0, 0.9);
            transform: scale(1.1);
        }

        .item-zoomed-image {
            max-width: 100%;
            max-height: 100%;
            border-radius: var(--radius);
        }

        /* Rarity Colors */
        .item-rarity-value.common {
            background: rgba(176, 176, 176, 0.15);
            color: #b0b0b0;
            border-color: rgba(176, 176, 176, 0.3);
        }

        .item-rarity-value.uncommon {
            background: rgba(0, 217, 163, 0.15);
            color: #00d9a3;
            border-color: rgba(0, 217, 163, 0.3);
        }

        .item-rarity-value.rare {
            background: rgba(92, 68, 169, 0.15);
            color: var(--accent);
            border-color: rgba(92, 68, 169, 0.3);
        }

        .item-rarity-value.epic {
            background: rgba(162, 0, 255, 0.15);
            color: #a200ff;
            border-color: rgba(162, 0, 255, 0.3);
        }

        .item-rarity-value.legendary {
            background: rgba(255, 165, 0, 0.15);
            color: var(--warning);
            border-color: rgba(255, 165, 0, 0.3);
        }

        /* Animation for form elements */
        @keyframes item-fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .item-content > * {
            animation: item-fadeIn 0.5s ease forwards;
            opacity: 0;
        }

        .item-content > *:nth-child(1) { animation-delay: 0.1s; }
        .item-content > *:nth-child(2) { animation-delay: 0.2s; }
        .item-content > *:nth-child(3) { animation-delay: 0.3s; }
        .item-content > *:nth-child(4) { animation-delay: 0.4s; }
        .item-content > *:nth-child(5) { animation-delay: 0.5s; }
        .item-content > *:nth-child(6) { animation-delay: 0.6s; }
        .item-content > *:nth-child(7) { animation-delay: 0.7s; }

        /* Loading animation */
        @keyframes item-spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .item-fa-spinner {
            animation: item-spin 1s linear infinite;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .item-container {
                max-width: 100%;
            }
            
            .item-content {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
            }
            
            .item-header {
                padding: 20px;
            }
            
            .item-logo-text {
                font-size: 24px;
            }
            
            .item-name {
                font-size: 22px;
            }
            
            .item-purchase-section {
                padding: 20px;
            }
            
            .item-modal-content {
                padding: 30px;
                max-width: 400px;
            }
            
            .item-auth-buttons {
                flex-direction: column;
            }
            
            .item-login-btn, .item-register-btn {
                width: 100%;
                justify-content: center;
            }
            
            .item-modal-buttons {
                flex-direction: column;
            }
            
            .item-modal-btn {
                width: 100%;
            }
            
            .item-seller-profile {
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }
            
            .item-seller-details {
                text-align: center;
            }
            
            .item-star-buttons-container {
                justify-content: center;
            }
            
            .item-rate-star {
                padding: 6px 8px;
                font-size: 16px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .item-container {
                border-radius: 8px;
            }
            
            .item-header {
                padding: 16px;
            }
            
            .item-name {
                font-size: 20px;
            }
            
            .item-game {
                font-size: 14px;
            }
            
            .item-content {
                gap: 16px;
                padding: 16px;
            }
            
            .item-details {
                gap: 16px;
            }
            
            .item-detail-group {
                padding: 16px;
            }
            
            .item-purchase-section {
                padding: 16px;
            }
            
            .item-price-value {
                font-size: 24px;
            }
            
            .item-modal-content {
                padding: 24px;
            }
            
            .item-guest-login-prompt {
                padding: 20px;
            }
            
            .item-seller-profile {
                flex-direction: column;
                text-align: center;
                gap: 12px;
            }
            
            .item-seller-avatar {
                width: 60px;
                height: 60px;
            }
            
            .item-avatar-placeholder {
                font-size: 20px;
            }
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
    @php
        $user = auth()->user();
        // Fix: Check if user exists before accessing properties
        $userBalance = $user ? ($user->gs_coins ?? 0) : 0;
        $itemPrice = $item->price ?? 1;
        $canBuy = $user && $userBalance >= $itemPrice;
        $isTrading = $item->bot_status !== 'holding';
        $isGuest = !auth()->check();
        $dashboardRoute = auth()->check() ? route('user.dashboard') : route('guest.dashboard');
        $isOwnItem = $user && $item->user_id === $user->id;
        
        // Steam image URLs
        $steamUrls = [
            "https://steamcommunity-a.akamaihd.net/economy/image/" . ($item->icon_url ?? ''),
            "https://community.cloudflare.steamstatic.com/economy/image/" . ($item->icon_url ?? ''),
            "http://cdn.steamcommunity.com/economy/image/" . ($item->icon_url ?? ''),
            $item->full_icon_url // original
        ];

        // Generate unique view session ID
        $viewSessionId = uniqid('view_', true);
        
        // Additional item stats
        $itemStats = [
            'market_volume' => rand(50, 500),
            'avg_price' => round($itemPrice * (0.8 + (rand(0, 40) / 100)), 2),
            'price_trend' => ['up', 'down', 'stable'][rand(0, 2)],
            'last_updated' => now()->subHours(rand(1, 24))->format('M j, Y H:i')
        ];

        // Get seller rating data (same as profile page)
        $seller = $item->user ?? null;
        if ($seller) {
            $averageRating = $seller->ratingsReceived()->avg('rating') ?? 0;
            $ratingCount = $seller->ratingsReceived()->count();
            $fullStars = floor($averageRating);
            $halfStar = ($averageRating - $fullStars) >= 0.5;
        } else {
            $averageRating = 0;
            $ratingCount = 0;
            $fullStars = 0;
            $halfStar = false;
        }
    @endphp

    <!-- Animated background elements -->
    <div class="item-bg-elements">
        <div class="item-bg-element"></div>
        <div class="item-bg-element"></div>
        <div class="item-bg-element"></div>
    </div>

    <!-- Main page wrapper container -->
    <div class="item-page-wrapper-container">
        <!-- Main page wrapper -->
        <div class="item-page-wrapper">
            <!-- Navigation components at the top -->
            @if(!$isGuest)
                <x-left-navigation />
                <x-header />
            @endif

            <!-- Centered content area -->
            <div class="item-content-center">
                <div class="item-container">
                    <!-- Item Header with enhanced info -->
                    <div class="item-header">
                        <div class="item-logo">
                            <i class="fas fa-gamepad item-logo-icon"></i>
                            <div class="item-logo-text">GameStuff</div>
                        </div>
                        <h1 class="item-name">{{ $item->name ?? 'Unknown Item' }}</h1>
                        <div class="item-game">{{ $gameName ?? 'Unknown Game' }}</div>
                    </div>

                    @if(!$item)
                        <!-- Unknown Item -->
                        <div class="item-content">
                            <div class="item-error-message">
                                <i class="fas fa-exclamation-triangle"></i>
                                <h3>Item Not Found</h3>
                                <p>This item is no longer available or doesn't exist.</p>
                            </div>
                        </div>

                    @elseif($item->bot_status === 'delivered')
                        <!-- Sold Item -->
                        <div class="item-content">
                            <div class="item-error-message">
                                <i class="fas fa-shopping-bag"></i>
                                <h3>Item Sold</h3>
                                <p>This item has been sold and is no longer available.</p>
                                <p>Redirecting to dashboard in <span class="item-countdown" id="exitCountdown">10</span> seconds...</p>
                            </div>
                        </div>

                        <script>
                            let countdown = 10;
                            const countdownEl = document.getElementById('exitCountdown');
                            const interval = setInterval(() => {
                                countdown--;
                                countdownEl.textContent = countdown;
                                if(countdown <= 0) {
                                    clearInterval(interval);
                                    window.location.href = "{{ $dashboardRoute }}";
                                }
                            }, 1000);
                        </script>

                    @else
                        <!-- Available Item -->
                        <div class="item-content">
                            <!-- Left Column -->
                            <div class="item-left-column">
                                <!-- Item Image with enhanced container -->
                                <div class="item-image-container">
                                    <div class="item-image-frame">
                                        <img src="{{ $steamUrls[0] }}" 
                                            alt="{{ $item->name }}" 
                                            class="item-image"
                                            data-fallback1="{{ $steamUrls[1] }}"
                                            data-fallback2="{{ $steamUrls[2] }}"
                                            data-fallback3="{{ $steamUrls[3] }}"
                                            onerror="handleImageError(this)" />
                                        <div class="item-image-overlay">
                                            <button class="item-overlay-btn" id="zoomImage">
                                                <i class="fas fa-search-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Seller Information - Same width as image -->
                                <div class="item-seller-info-container">
                                    <div class="item-detail-group item-seller-info">
                                        <div class="item-detail-title">Seller</div>
                                        <div class="item-detail-value">
                                            @if($isGuest)
                                                <a href="javascript:void(0)" onclick="showSellerLoginModal()" style="color: var(--primary); text-decoration: none; cursor: pointer;">
                                                    <div class="item-seller-profile">
                                                        <div class="item-seller-avatar">
                                                            @if($item->user->profile && $item->user->profile->profile_picture)
                                                                <img src="{{ asset('storage/' . $item->user->profile->profile_picture) }}" 
                                                                    alt="{{ $item->user->username }}" 
                                                                    class="item-avatar-image" />
                                                            @else
                                                                <div class="item-avatar-placeholder">
                                                                    {{ strtoupper(substr($item->user->username, 0, 1)) }}
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <div class="item-seller-details">
                                                            <div class="item-seller-name">{{ $item->user->username }}</div>
                                                            <!-- Updated Rating Display - Same as Profile Page -->
                                                            <div class="item-seller-rating">
                                                                <div class="item-stars-display">
                                                                    @for ($i = 1; $i <= 5; $i++)
                                                                        @if ($i <= $fullStars)
                                                                            <i class="fas fa-star filled"></i>
                                                                        @elseif ($i == $fullStars + 1 && $halfStar)
                                                                            <i class="fas fa-star-half-alt filled"></i>
                                                                        @else
                                                                            <i class="far fa-star"></i>
                                                                        @endif
                                                                    @endfor
                                                                    <span class="item-rating-info">
                                                                        <span class="item-average-rating">{{ number_format($averageRating, 1) }}/5</span>
                                                                        <span class="item-ratings-count">({{ $ratingCount }} rating{{ $ratingCount !== 1 ? 's' : '' }})</span>
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </a>
                                            @else
                                                <a href="{{ route('profile.public', $item->user->username) }}" style="color: var(--primary); text-decoration: none;">
                                                    <div class="item-seller-profile">
                                                        <div class="item-seller-avatar">
                                                            @if($item->user->profile && $item->user->profile->profile_picture)
                                                                <img src="{{ asset('storage/' . $item->user->profile->profile_picture) }}" 
                                                                    alt="{{ $item->user->username }}" 
                                                                    class="item-avatar-image" />
                                                            @else
                                                                <div class="item-avatar-placeholder">
                                                                    {{ strtoupper(substr($item->user->username, 0, 1)) }}
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <div class="item-seller-details">
                                                            <div class="item-seller-name">{{ $item->user->username }}</div>
                                                            <!-- Updated Rating Display - Same as Profile Page -->
                                                            <div class="item-seller-rating">
                                                                <div class="item-stars-display">
                                                                    @for ($i = 1; $i <= 5; $i++)
                                                                        @if ($i <= $fullStars)
                                                                            <i class="fas fa-star filled"></i>
                                                                        @elseif ($i == $fullStars + 1 && $halfStar)
                                                                            <i class="fas fa-star-half-alt filled"></i>
                                                                        @else
                                                                            <i class="far fa-star"></i>
                                                                        @endif
                                                                    @endfor
                                                                    <span class="item-rating-info">
                                                                        <span class="item-average-rating">{{ number_format($averageRating, 1) }}/5</span>
                                                                        <span class="item-ratings-count">({{ $ratingCount }} rating{{ $ratingCount !== 1 ? 's' : '' }})</span>
                                                                    </span>
                                                                </div>
                                                                
                                                                {{-- Rating buttons moved below seller profile --}}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </a>
                                            @endif
                                            {{-- Rating Buttons (moved below seller) --}}
                                            @auth
                                                @if(auth()->user()->id !== $item->user->id)
                                                    <div class="item-stars-buttons" style="margin-top:12px;">
                                                        <label>Rate this seller:</label>
                                                        <div class="item-star-buttons-container">
                                                            @for ($i = 1; $i <= 5; $i++)
                                                                <button type="button" class="item-rate-star" data-rating="{{ $i }}">★</button>
                                                            @endfor
                                                        </div>
                                                    </div>
                                                @endif
                                            @endauth
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="item-details">
                                <div class="item-detail-group item-price-group">
                                    <div class="item-detail-title">Price</div>
                                    <div class="item-detail-value item-price-value">{{ number_format($item->price) }} GSCoins</div>
                                </div>

                                <div class="item-detail-group">
                                    <div class="item-detail-title">Rarity</div>
                                    <div class="item-detail-value">
                                        <span class="item-rarity-value {{ strtolower(str_replace(' ', '-', $item->rarity ?? 'unknown')) }}">{{ $item->rarity ?? 'Unknown' }}</span>
                                    </div>
                                </div>

                                <div class="item-detail-group">
                                    <div class="item-detail-title">Tags</div>
                                    <div class="item-tags-container">
                                        @if($item->tags)
                                            @foreach(explode(',', $item->tags) as $tag)
                                                <span class="item-tag">{{ trim($tag) }}</span>
                                            @endforeach
                                        @else
                                            <span class="item-no-tags">None</span>
                                        @endif
                                    </div>
                                </div>

                                @if($item->lore)
                                    <div class="item-detail-group">
                                        <div class="item-detail-title">Description</div>
                                        <div class="item-detail-value item-lore-text">{{ $item->lore }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Purchase Section -->
                        <div class="item-purchase-section">

                            @if($isGuest)
                                <!-- Guest View -->
                                <div class="item-guest-login-prompt">
                                    <i class="fas fa-lock" style="font-size: 32px; margin-bottom: 15px; color: var(--primary);"></i>
                                    <h3>Sign In to Purchase</h3>
                                    <p>You need to be logged in to make purchases on GameStuff</p>
                                    <div class="item-auth-buttons">
                                        <a href="{{ route('login') }}" class="item-login-btn">
                                            <i class="fas fa-sign-in-alt"></i> Sign In
                                        </a>
                                        <a href="{{ route('register') }}" class="item-register-btn">
                                            <i class="fas fa-user-plus"></i> Create Account
                                        </a>
                                    </div>     
                                    <a href="{{ url('/') }}" class="item-btn secondary nav-btn">
                                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                                    </a>
                                </div>

                            @elseif($isOwnItem)
                                <!-- User owns the item -->
                                <div class="item-error-message">
                                    <i class="fas fa-info-circle"></i>
                                    <h3>Own Item</h3>
                                    <p>You cannot purchase your own listed item.</p>
                                </div>

                            @elseif($user && !$user->steam_id)
                                <div class="item-error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <h3>Connect Steam Account</h3>
                                    <p>You need to link your GameStuff account to Steam before you can trade or purchase items.</p>
                                    <a href="{{ route('steam.login') }}" class="connect-steam-btn" style="color: #1e90ff;">
                                        <i class="fab fa-steam"></i> Connect Steam
                                    </a>
                                </div>

                            @else
                                @php
                                    // Only executed for authenticated users with Steam linked
                                    $tradeDisabled = $user ? ($user->trade_disabled ?? 0) : 0;
                                    $tradeBanEnds = $user ? $user->trade_ban_ends_at : null;
                                @endphp

                                <!-- Authenticated user purchase form -->
                                <form method="POST" action="{{ route('item.buy', $item->id) }}" 
                                    id="buyForm" 
                                    data-item-id="{{ $item->id }}" 
                                    data-bot-status="{{ $item->bot_status }}"
                                    data-user-id="{{ $user->id }}"
                                    data-view-session="{{ $viewSessionId }}">
                                    @csrf
                                    <input type="hidden" name="view_session_id" value="{{ $viewSessionId }}">

                                    @if($tradeDisabled)
                                        <!-- Trade banned -->
                                        <button type="button" class="item-buy-btn" disabled style="background-color: #b71c1c; color: #fff;">
                                            ⚠ You are trade banned until {{ \Carbon\Carbon::parse($tradeBanEnds)->format('M d, Y H:i') }}
                                        </button>
                                    @else
                                        <!-- Normal purchase button -->
                                        <button type="button" class="item-buy-btn {{ $isTrading ? 'trading' : '' }}" 
                                                {{ $isTrading || !$canBuy ? 'disabled' : '' }}
                                                onclick="showPurchaseConfirmation()">
                                            @if($isTrading)
                                                <i class="fas fa-sync-alt item-fa-spinner"></i> Item Being Traded
                                            @elseif($canBuy)
                                                <i class="fas fa-shopping-cart"></i> Purchase Now
                                            @else
                                                <i class="fas fa-wallet"></i> Insufficient Funds
                                            @endif
                                        </button>

                                        @if(!$canBuy)
                                            <div class="item-insufficient-funds">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                You need <strong>{{ number_format($itemPrice - $userBalance) }} GSCoins</strong> more to purchase this item.
                                                <br>
                                                <small>Your balance: {{ number_format($userBalance) }} GSCoins | Item price: {{ number_format($itemPrice) }} GSCoins</small>
                                                <div class="item-funding-options">
                                                    <a href="{{ route('wallet.deposit') }}" class="item-funding-btn">
                                                        <i class="fas fa-plus-circle"></i> Add Funds
                                                    </a>
                                                </div>
                                            </div>
                                        @endif
                                    @endif
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Purchase Confirmation Modal -->
    <div id="purchaseConfirmationModal" class="item-modal item-hidden">
        <div class="item-modal-content item-modal-info">
            <div class="item-modal-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <h3>Confirm Purchase</h3>
            <p id="purchaseConfirmationMessage">
                Are you sure you want to purchase <strong>"{{ $item->name ?? 'Unknown Item' }}"</strong> for 
                <strong>{{ number_format($item->price ?? 0) }} GSCoins</strong>?
                <br><br>
                <small>Your current balance: {{ number_format($userBalance) }} GSCoins</small>
                <br>
                <small>Balance after purchase: {{ number_format($userBalance - ($item->price ?? 0)) }} GSCoins</small>
            </p>
            <div class="item-modal-buttons">
                <button class="item-modal-btn primary" onclick="confirmPurchase()">
                    <i class="fas fa-check"></i> Yes, Purchase Now
                </button>
                <button class="item-modal-btn secondary" onclick="closePurchaseConfirmation()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="buySuccessModal" class="item-modal item-hidden">
        <div class="item-modal-content item-modal-success">
            <div class="item-modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3>Trade Initiated</h3>
            <p id="buySuccessMessage">Trade successfully initiated. Please check your Steam Client or Steam Guard to accept the trade. Do not exit this page.</p>
            <div class="item-modal-buttons">
                <button class="item-modal-btn primary" onclick="closeBuySuccessModal()">Understood</button>
            </div>
        </div>
    </div>

    <!-- Failed Modal -->
    <div id="buyFailedModal" class="item-modal item-hidden">
        <div class="item-modal-content item-modal-error">
            <div class="item-modal-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3>Trade Failed</h3>
            <p>
                <span id="buyFailedText">Trade could not be initiated. The item may currently be unavailable for trade.</span>
                <br><br>
                Retry in <span class="item-countdown" id="retryCountdown">30</span> seconds.
            </p>
            <div class="item-modal-buttons">
                <button id="retryBuyButton" class="item-modal-btn primary" disabled>Retry Now</button>
                <button class="item-modal-btn secondary" onclick="closeBuyFailedModal()">Close</button>
            </div>
        </div>
    </div>

    <!-- Delivered Modal -->
    <div id="buyDeliveredModal" class="item-modal item-hidden">
        <div class="item-modal-content item-modal-info">
            <div class="item-modal-icon">
                <i class="fas fa-gift"></i>
            </div>
            <h3>Trade Completed!</h3>
            <p id="buyDeliveredMessage">Trade delivered! Redirecting to dashboard in <span class="item-countdown" id="deliveredCountdown">10</span> seconds...</p>
            <div class="item-modal-buttons">
                <button id="exitPageButton" class="item-modal-btn primary">Exit Now</button>
            </div>
        </div>
    </div>

    <!-- Someone Else Trading Modal -->
    <div id="someoneTradingModal" class="item-modal item-hidden">
        <div class="item-modal-content item-modal-warning">
            <div class="item-modal-icon">
                <i class="fas fa-users"></i>
            </div>
            <h3>Item Being Traded</h3>
            <p id="someoneTradingMessage">Another user is currently attempting to trade this item. If they complete the purchase, this item will no longer be available.</p>
            <div class="item-modal-buttons">
                <button class="item-modal-btn primary" onclick="closeSomeoneTradingModal()">Continue Viewing</button>
                <button class="item-modal-btn secondary" onclick="leaveItemPage()">Leave Page</button>
            </div>
        </div>
    </div>

    <!-- Seller Login Required Modal -->
    <div id="sellerLoginModal" class="item-modal item-hidden">
        <div class="item-modal-content item-modal-info">
            <div class="item-modal-icon">
                <i class="fas fa-user-lock"></i>
            </div>
            <h3>Sign In Required</h3>
            <p>You need to be logged in to view seller profiles and learn more about the community members you're trading with.</p>
            <div class="item-modal-buttons">
                <button class="item-modal-btn primary" onclick="redirectToSellerLogin()">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
                <button class="item-modal-btn secondary" onclick="redirectToSellerRegister()">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
                <button class="item-modal-btn secondary" onclick="closeSellerLoginModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Image Zoom Modal -->
    <div id="imageZoomModal" class="item-modal item-hidden">
        <div class="item-modal-content item-image-zoom-content">
            <button class="item-close-zoom" onclick="closeImageZoom()">
                <i class="fas fa-times"></i>
            </button>
            <img src="{{ $steamUrls[0] }}" alt="{{ $item->name }}" class="item-zoomed-image">
        </div>
    </div>

    <script>
        let pollingInterval = null;
        let viewSessionId = "{{ $viewSessionId }}";
        let currentItemId = "{{ $item->id ?? '' }}";
        let currentUserId = "{{ $user->id ?? '' }}";
        let isSubscribed = false;

        // ===== Purchase Confirmation Functions =====
        function showPurchaseConfirmation() {
            const modal = document.getElementById('purchaseConfirmationModal');
            modal.classList.remove('item-hidden');
        }

        function closePurchaseConfirmation() {
            document.getElementById('purchaseConfirmationModal').classList.add('item-hidden');
        }

        function confirmPurchase() {
            closePurchaseConfirmation();
            // Trigger the actual form submission
            const buyForm = document.getElementById('buyForm');
            if (buyForm) {
                buyForm.dispatchEvent(new Event('submit'));
            }
        }

        // ===== Image Zoom Functionality =====
        function openImageZoom() {
            const modal = document.getElementById('imageZoomModal');
            modal.classList.remove('item-hidden');
        }

        function closeImageZoom() {
            document.getElementById('imageZoomModal').classList.add('item-hidden');
        }

        // ===== Real-time Communication Setup =====
        function initializeViewTracking() {
            if (!currentItemId || !currentUserId) {
                console.log('Skipping view tracking: missing itemId or userId');
                return;
            }

            console.log('Initializing view tracking for item:', currentItemId);

            // Join the item view channel
            if (typeof Echo !== 'undefined') {
                Echo.join(`item-view.${currentItemId}`)
                    .here((users) => {
                        console.log(`Users currently viewing this item: ${users.length}`);
                        updateViewerCount(users.length);
                    })
                    .joining((user) => {
                        console.log(`User joined: ${user.name}`);
                        updateViewerCount(document.querySelectorAll('.viewer-indicator').length + 1);
                    })
                    .leaving((user) => {
                        console.log(`User left: ${user.name}`);
                        updateViewerCount(Math.max(0, document.querySelectorAll('.viewer-indicator').length - 1));
                    })
                    .listen('.ItemViewUpdated', (e) => {
                        console.log('Viewer count updated via event:', e.viewerCount);
                        updateViewerCount(e.viewerCount);
                    })
                    .listen('.SomeoneTradingItem', (e) => {
                        console.log('SomeoneTradingItem event received:', e);
                        // Don't show modal if current user is the one trading
                        if (e.initiatorUserId != currentUserId) {
                            showSomeoneTradingModal(e.initiatorUserName);
                        }
                    });

                isSubscribed = true;
                console.log('Subscribed to item-view channel');
            } else {
                console.error('Echo is not defined. Make sure Laravel Echo is properly initialized.');
            }

            // Notify server that user is viewing this item
            fetch('/api/item-view/join', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    item_id: currentItemId,
                    view_session_id: viewSessionId,
                    user_id: currentUserId
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Joined item view session:', data);
                updateViewerCount(data.viewer_count);
            })
            .catch(err => {
                console.error('Failed to join item view:', err);
            });
        }

        function updateViewerCount(count) {
            let indicator = document.querySelector('.viewer-indicator');
            if (!indicator && count > 1) {
                // Create viewer indicator if it doesn't exist
                const header = document.querySelector('.item-header');
                if (header) {
                    indicator = document.createElement('div');
                    indicator.className = 'viewer-indicator';
                    indicator.innerHTML = `<i class="fas fa-eye"></i> ${count} people viewing this item`;
                    header.appendChild(indicator);
                }
            } else if (indicator) {
                if (count > 1) {
                    indicator.innerHTML = `<i class="fas fa-eye"></i> ${count} people viewing this item`;
                    indicator.style.display = 'block';
                } else {
                    indicator.style.display = 'none';
                }
            }
        }

        function showSomeoneTradingModal(initiatorName) {
            const modal = document.getElementById('someoneTradingModal');
            const message = document.getElementById('someoneTradingMessage');
            
            message.textContent = `${initiatorName} is currently attempting to trade this item. If they complete the purchase, this item will no longer be available.`;
            
            modal.classList.remove('item-hidden');
            
            // Auto-close after 10 seconds
            setTimeout(() => {
                if (!modal.classList.contains('item-hidden')) {
                    closeSomeoneTradingModal();
                }
            }, 10000);
        }

        function closeSomeoneTradingModal() {
            document.getElementById('someoneTradingModal').classList.add('item-hidden');
        }

        function leaveItemPage() {
            window.location.href = "{{ $dashboardRoute }}";
        }

        // ===== Image Error Handling =====
        function handleImageError(img) {
            const fallback1 = img.getAttribute('data-fallback1');
            const fallback2 = img.getAttribute('data-fallback2');
            const fallback3 = img.getAttribute('data-fallback3');
            
            if (img.src !== fallback1 && fallback1) {
                img.src = fallback1;
            } else if (img.src !== fallback2 && fallback2) {
                img.src = fallback2;
            } else if (img.src !== fallback3 && fallback3) {
                img.src = fallback3;
            } else {
                // Final fallback
                img.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMWExYTFhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg==';
            }
        }

        // ===== Modal Helpers =====
        function showSuccessModal(message) {
            const modal = document.getElementById('buySuccessModal');
            document.getElementById('buySuccessMessage').textContent = message;
            modal.classList.remove('item-hidden');
        }

        function closeBuySuccessModal() { 
            document.getElementById('buySuccessModal').classList.add('item-hidden'); 
        }

        function showFailedModal(message) {
            const modal = document.getElementById('buyFailedModal');
            const buyBtn = document.querySelector('.item-buy-btn');
            document.getElementById('buyFailedText').textContent = message;
            modal.classList.remove('item-hidden');

            if(buyBtn){ 
                buyBtn.disabled = true; 
                buyBtn.dataset.originalText = buyBtn.innerHTML; 
                buyBtn.innerHTML = '<i class="fas fa-clock"></i> Purchase (30s)'; 
            }
            startRetryCountdown();
        }

        function closeBuyFailedModal(){ 
            document.getElementById('buyFailedModal').classList.add('item-hidden'); 
        }

        function showDeliveredModal(message){
            const modal = document.getElementById('buyDeliveredModal');
            const countdownEl = document.getElementById('deliveredCountdown');
            let countdown = 10;
            modal.classList.remove('item-hidden');
            document.getElementById('buyDeliveredMessage').textContent = message;
            countdownEl.textContent = countdown;
            
            const interval = setInterval(() => {
                countdown--;
                countdownEl.textContent = countdown;
                if(countdown <= 0){ 
                    clearInterval(interval); 
                    window.location.href = "{{ $dashboardRoute }}"; 
                }
            }, 1000);
            
            document.getElementById('exitPageButton').onclick = () => { 
                clearInterval(interval); 
                window.location.href = "{{ $dashboardRoute }}"; 
            };
        }

        function startRetryCountdown(){
            const countdownEl = document.getElementById('retryCountdown');
            const retryBtn = document.getElementById('retryBuyButton');
            const buyBtn = document.querySelector('.item-buy-btn');
            let countdown = 30;
            retryBtn.disabled = true;
            if(buyBtn) buyBtn.disabled = true;
            countdownEl.textContent = countdown;
            
            const interval = setInterval(() => {
                countdown--;
                countdownEl.textContent = countdown;
                if(buyBtn) buyBtn.innerHTML = `<i class="fas fa-clock"></i> Purchase (${countdown}s)`;
                if(countdown <= 0){
                    clearInterval(interval);
                    retryBtn.disabled = false;
                    if(buyBtn){ 
                        buyBtn.disabled = false; 
                        buyBtn.innerHTML = buyBtn.dataset.originalText; 
                    }
                }
            }, 1000);
        }

        // ===== Polling =====
        function startPolling(itemId){
            if(pollingInterval) clearInterval(pollingInterval);
            pollingInterval = setInterval(async () => {
                try{
                    const res = await fetch(`/api/steam/trade-status/db/${itemId}`);
                    const data = await res.json();
                    if(data.status === 'pending') return;
                    clearInterval(pollingInterval);
                    
                    if(data.status==='accepted'){ 
                        closeBuySuccessModal(); 
                        showFailedModal('❌ Trade could not be completed.'); 
                    }
                    else if(data.status==='delivered'){ 
                        closeBuyFailedModal(); 
                        closeBuySuccessModal(); 
                        showDeliveredModal('🎉 Trade delivered!'); 
                    }
                    else if(data.status==='declined'){ 
                        closeBuySuccessModal(); 
                        showFailedModal('❌ Trade was declined.'); 
                    }
                } catch(err){ 
                    console.error('Polling error:', err); 
                }
            }, 1000);
        }

        // ===== Buy Form =====
        const buyForm = document.getElementById('buyForm');
        if(buyForm) {
            buyForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const itemId = this.dataset.itemId;
                const botStatus = this.dataset.botStatus;
                
                if(botStatus !== 'holding'){
                    showFailedModal('⚠️ This item is currently being traded. Please wait and try again later.');
                    return;
                }

                const formData = new FormData(this);
                
                showSuccessModal('✅ Trade successfully initiated. Please check your Steam client to accept the trade. Note that the trade offer will expire in 5 minutes. Do not close this page until declined or confirmed.');

                try {
                    const response = await fetch(this.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': this.querySelector('input[name="_token"]').value
                        },
                        body: formData
                    });

                    const data = await response.json();
                    console.log('✅ Buy response:', data);
                    
                    if(!response.ok || !data.success){ 
                        closeBuySuccessModal(); 
                        showFailedModal(data.message || '❌ Trade could not be initiated. The item may currently be unavailable for trade.'); 
                    } else { 
                        startPolling(itemId); 
                    }
                } catch(err) {
                    console.error('❌ Buy request error:', err);
                    closeBuySuccessModal();
                    showFailedModal('❌ Network error. Please try again later.');
                }
            });

            // Retry button triggers buy again
            document.getElementById('retryBuyButton').addEventListener('click', () => {
                closeBuyFailedModal();
                buyForm.dispatchEvent(new Event('submit'));
            });
        }

        // ===== Rating System (Same as Profile Page) =====
        function initializeRatingSystem() {
            const starButtons = document.querySelectorAll('.item-stars-buttons .item-rate-star');
            const starsDisplay = document.querySelector('.item-seller-rating .item-stars-display');
            const averageRatingSpan = starsDisplay ? starsDisplay.querySelector('.item-average-rating') : null;
            const ratingsCountSpan = starsDisplay ? starsDisplay.querySelector('.item-ratings-count') : null;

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
                    html += ' <span class="item-average-rating">' + avgRating.toFixed(1) + '/5</span>';
                }

                if (ratingsCountSpan) {
                    html += ' <span class="item-ratings-count">(' + totalRatings + ' rating' + (totalRatings !== 1 ? 's' : '') + ')</span>';
                }

                starsDisplay.innerHTML = html;
            }

            starButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const rating = this.dataset.rating;
                    const sellerId = {{ $item->user->id ?? 'null' }};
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
            const sellerId = {{ $item->user->id ?? 'null' }};
            if (sellerId) {
                fetch(`/user/${sellerId}/average-rating`)
                    .then(res => res.json())
                    .then(avgData => renderStars(avgData.average_rating, avgData.total_ratings));
            }
        }

        // ===== UI Interactions =====
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, initializing view tracking...');
            if (currentItemId && currentUserId) {
                initializeViewTracking();
            } else {
                console.log('Skipping view tracking - no item or user ID');
            }

            // Image zoom functionality
            const zoomBtn = document.getElementById('zoomImage');
            if (zoomBtn) {
                zoomBtn.addEventListener('click', openImageZoom);
            }

            // Initialize rating system
            initializeRatingSystem();

            // Clean up when leaving page
            window.addEventListener('beforeunload', function() {
                if (currentItemId && currentUserId) {
                    // Use sendBeacon for more reliable cleanup
                    const data = JSON.stringify({
                        item_id: currentItemId,
                        view_session_id: viewSessionId,
                        user_id: currentUserId
                    });
                    
                    navigator.sendBeacon('/api/item-view/leave', new Blob([data], {
                        type: 'application/json'
                    }));
                }
            });
        });

        // Close modals when clicking outside
        document.addEventListener('click', (e) => {
            if(e.target.classList.contains('item-modal')) {
                e.target.classList.add('item-hidden');
            }
        });

        // Close confirmation modal with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closePurchaseConfirmation();
                closeImageZoom();
            }
        });

        // Seller login modal functions
        function showSellerLoginModal() {
            const modal = document.getElementById('sellerLoginModal');
            modal.classList.remove('item-hidden');
        }

        function closeSellerLoginModal() {
            const modal = document.getElementById('sellerLoginModal');
            modal.classList.add('item-hidden');
        }

        function redirectToSellerLogin() {
            window.location.href = '{{ route('login') }}';
        }

        function redirectToSellerRegister() {
            window.location.href = '{{ route('register') }}';
        }
    </script>
</body>
</html>