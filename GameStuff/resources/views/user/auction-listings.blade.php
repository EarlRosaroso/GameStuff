<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>My Auction Listings - GameStuff</title>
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
            margin-bottom: 40px;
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
            margin-bottom: 20px;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin: 5px 0;
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 40px;
        }

        /* Game Tabs */
        .game-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .tab-btn {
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
            border: none;
            font-family: inherit;
        }

        .tab-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .tab-btn.active {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .tab-count {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 12px;
            padding: 2px 8px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 4px;
        }

        /* Controls Section */
        .controls-section {
            margin-bottom: 30px;
        }

        .controls-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .total-items-container {
            flex: 0 0 auto;
        }

        .total-items-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: rgba(92, 68, 169, 0.1);
            border: 1px solid rgba(92, 68, 169, 0.3);
            border-radius: var(--radius);
            color: var(--accent);
            font-weight: 600;
        }

        .total-count {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .total-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Listing header */
        .listing-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .section-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
        }

        /* Inventory Container */
        .inventory-container {
            background: rgba(42, 39, 48, 0.3);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 20px;
            margin-bottom: 40px;
        }

        /* Inventory Grid */
        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .item-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 380px;
            cursor: pointer;
        }

        .item-card::before {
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

        .item-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .item-card:hover::before {
            opacity: 1;
        }

        .item-card.inactive {
            opacity: 0.7;
        }

        .item-card.inactive:hover {
            transform: none;
            box-shadow: none;
            border-color: var(--border);
        }

        .item-card.inactive::before {
            display: none;
        }

        .item-card.processing {
            opacity: 0.7;
        }

        .item-card.processing:hover {
            transform: none;
            box-shadow: none;
            border-color: var(--border);
        }

        .item-card.processing::before {
            display: none;
        }

        .item-image {
            width: 100%;
            height: 120px;
            object-fit: contain;
            margin-bottom: 16px;
            border-radius: var(--radius-sm);
            background: var(--card-bg-light);
            flex-shrink: 0;
            padding: 10px;
        }

        .item-name {
            font-family: 'Torus', sans-serif;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
            font-size: 1rem;
            line-height: 1.3;
            flex-shrink: 0;
            min-height: 2.6em;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .item-game {
            display: inline-block;
            padding: 4px 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .item-details {
            margin-bottom: 15px;
            text-align: left;
        }

        .detail-row {
            display: flex;
            margin-bottom: 8px;
            align-items: flex-start;
        }

        .detail-label {
            font-weight: 600;
            color: var(--text-light);
            min-width: 55px;
            font-size: 0.85rem;
        }

        .detail-value {
            color: var(--text);
            flex: 1;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .status-holding {
            color: var(--success);
        }

        .status-processing {
            color: var(--warning);
        }

        .status-error {
            color: var(--danger);
        }

        .trade-lock {
            color: var(--warning);
        }

        .item-actions {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .bid-form, .return-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 0;
        }

        .price-input {
            width: 100%;
            padding: 8px 10px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .price-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .price-input:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .list-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: var(--radius);
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.9rem;
            width: 100%;
            border: none;
            cursor: pointer;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .list-btn:hover:not(:disabled) {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .list-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .update-btn {
            background: var(--success);
        }

        .update-btn:hover:not(:disabled) {
            background: #218838;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .return-btn {
            background: var(--danger);
        }

        .return-btn:hover:not(:disabled) {
            background: #c9302c;
            box-shadow: 0 4px 12px rgba(217, 83, 79, 0.3);
        }

        .relist-btn {
            background: var(--primary);
        }

        .relist-btn:hover:not(:disabled) {
            background: var(--primary-dark);
            box-shadow: 0 4px 12px rgba(196, 43, 72, 0.3);
        }

        /* Bid locked message */
        .bid-locked {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: var(--radius-sm);
            padding: 12px;
            text-align: center;
            margin-top: 10px;
        }

        .bid-locked i {
            color: var(--warning);
            font-size: 1.2rem;
            margin-bottom: 5px;
        }

        .bid-locked strong {
            display: block;
            margin-bottom: 5px;
            color: var(--warning);
        }

        .bid-locked p {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin: 0;
        }

        /* Processing notice */
        .processing-notice {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: var(--radius-sm);
            padding: 12px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--warning);
        }

        .processing-notice i {
            margin-right: 5px;
        }

        /* Inactive overlay */
        .inactive-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 2;
            border-radius: var(--radius);
            color: var(--danger);
        }

        .inactive-overlay i {
            font-size: 2rem;
            margin-bottom: 8px;
        }

        /* Processing overlay */
        .processing-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 2;
            border-radius: var(--radius);
            color: var(--warning);
        }

        .processing-overlay i {
            font-size: 2rem;
            margin-bottom: 8px;
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
        }

        .empty-icon {
            font-size: 5rem;
            margin-bottom: 24px;
            color: var(--text-muted);
            opacity: 0.5;
        }

        .empty-state h3 {
            font-family: 'Torus', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
        }

        .empty-state p {
            color: var(--text-muted);
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .empty-state .btn {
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

        .empty-state .btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        /* Listing Sections */
        .listing-section {
            display: block;
        }

        .listing-section.hidden {
            display: none;
        }

        /* Modals */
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
            border-radius: var(--radius);
            padding: 40px;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: var(--shadow-lg);
        }

        .success-modal,
        .error-modal {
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

        .error-modal .modal-icon {
            color: var(--danger);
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
            margin-top: 20px;
        }

        .modal-content .btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        /* Relist Modal */
        .relist-modal-content {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            max-width: 500px;
            width: 100%;
            box-shadow: var(--shadow-lg);
        }

        .relist-modal-content h3 {
            font-family: 'Torus', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--text);
        }

        .relist-modal-content label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-light);
        }

        .relist-modal-content input {
            width: 100%;
            padding: 10px 12px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 0.9rem;
            transition: var(--transition);
            margin-bottom: 15px;
        }

        .relist-modal-content input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .relist-modal-content .text-xs {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: -10px;
            margin-bottom: 15px;
        }

        .relist-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
        }

        .relist-modal-actions button {
            padding: 10px 20px;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            border: none;
        }

        .relist-modal-actions .cancel-btn {
            background: var(--card-bg-light);
            color: var(--text);
            border: 1px solid var(--border);
        }

        .relist-modal-actions .cancel-btn:hover {
            background: var(--card-bg);
        }

        .relist-modal-actions .submit-btn {
            background: var(--primary);
            color: white;
        }

        .relist-modal-actions .submit-btn:hover {
            background: var(--primary-dark);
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
            .inventory-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }
            
            .header-content {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .header-titles h1 {
                font-size: 2rem;
            }

            .listing-header {
                flex-direction: column;
                gap: 16px;
                align-items: stretch;
                text-align: center;
            }

            .inventory-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 20px;
            }

            .modal-content {
                padding: 28px;
                margin: 1rem;
            }

            .game-tabs {
                flex-direction: column;
                align-items: stretch;
            }

            .tab-btn {
                justify-content: center;
            }

            .item-card {
                min-height: 360px;
            }

            .detail-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 2px;
            }

            .detail-label {
                min-width: auto;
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

            .inventory-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 16px;
            }

            .item-card {
                padding: 16px;
                min-height: 340px;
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
    <div class="container">
        <!-- Header Section -->
        <x-header />
        <!-- Header with Integrated Navigation -->
        <header class="main-header">
            <div class="header-content">

                <!-- Centered Title -->
                <div class="header-titles">
                    <h1>My Auction Listings</h1>
                </div>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Manage your active, inactive, and processing auction listings</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            <div id="listingsContent">
                <!-- Toggle Section -->
                <nav class="game-tabs">
                    <button class="tab-btn active" onclick="showSection('active', this)">
                        <i class="fas fa-rocket"></i> Active Listings
                        <span class="tab-count">{{ $activeItems->count() }}</span>
                    </button>
                    <button class="tab-btn" onclick="showSection('inactive', this)">
                        <i class="fas fa-clock"></i> Inactive Listings
                        <span class="tab-count">{{ $inactiveItems->count() }}</span>
                    </button>
                    <button class="tab-btn" onclick="showSection('processing', this)">
                        <i class="fas fa-spinner"></i> Processing
                        <span class="tab-count">{{ $processingItems->count() }}</span>
                    </button>
                </nav>

                <!-- Active Listings -->
                <div id="active" class="listing-section">
                    <div class="listing-header">
                        <h2 class="section-title">Active Listings</h2>
                        <div class="total-items-container">
                            <div class="total-items-badge">
                                <i class="fas fa-rocket"></i>
                                <span class="total-count">{{ $activeItems->count() }}</span>
                                <span class="total-label">items</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="inventory-container">
                        @if($activeItems->count() > 0)
                            <div class="inventory-grid">
                                @foreach($activeItems as $item)
                                    @php
                                        $steamUrls = [
                                            "https://steamcommunity-a.akamaihd.net/economy/image/{$item->icon_url}",
                                            "https://community.cloudflare.steamstatic.com/economy/image/{$item->icon_url}",
                                            "https://steamcdn-a.akamaihd.net/economy/image/{$item->icon_url}"
                                        ];
                                        $games = [
                                            730 => 'CS2',
                                            570 => 'Dota 2'
                                        ];
                                    @endphp
                                    
                                    <div class="item-card" data-item-id="{{ $item->id }}">
                                        <img 
                                            src="{{ $steamUrls[0] }}"
                                            alt="{{ $item->name }}"
                                            class="item-image"
                                            data-fallback1="{{ $steamUrls[1] }}"
                                            data-fallback2="{{ $steamUrls[2] }}"
                                            onerror="handleImageError(this)"
                                        >
                                        <h3 class="item-name">{{ $item->name }}</h3>
                                        <span class="item-game">{{ $games[$item->appid] ?? 'Unknown Game' }}</span>
                                        
                                        <div class="item-details">
                                            <div class="detail-row">
                                                <span class="detail-label">Starting Bid:</span>
                                                <span class="detail-value">{{ number_format($item->starting_bid ?? 0) }} GSCoins</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Status:</span>
                                                <span class="detail-value status-{{ $item->bot_status }}">
                                                    <i class="status-icon fas fa-{{ $item->bot_status === 'holding' ? 'check' : 'sync' }}"></i>
                                                    {{ ucfirst($item->bot_status) }}
                                                </span>
                                            </div>
                                            @if($item->trade_locked_until)
                                                <div class="detail-row">
                                                    <span class="detail-label">Trade Lock:</span>
                                                    <span class="detail-value trade-lock">
                                                        <i class="fas fa-lock"></i>
                                                        {{ \Carbon\Carbon::parse($item->trade_locked_until)->format('M j, Y H:i') }}
                                                    </span>
                                                </div>
                                            @endif

                                            @if($item->end_time)
                                                <div class="detail-row">
                                                    <span class="detail-label">End Time:</span>
                                                    <span class="detail-value">
                                                        <i class="fas fa-hourglass-end"></i>
                                                        {{ \Carbon\Carbon::parse($item->end_time)->format('M j, Y H:i') }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>

                                        <!-- ALLOW CRUD only when highest_bidder_id IS NULL -->
                                        @if(is_null($item->highest_bidder_id))
                                            <div class="item-actions">
                                                <form method="POST" action="{{ route('user.auction-listings.update-starting-bid', $item->id) }}" class="bid-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="form-group">
                                                        <input type="number" name="starting_bid" value="{{ $item->starting_bid }}" min="1" required class="price-input" placeholder="New starting bid">
                                                    </div>
                                                    <button type="submit" class="list-btn update-btn">
                                                        <i class="fas fa-sync-alt"></i> Update Bid
                                                    </button>
                                                </form>
                                                
                                                <form method="POST" action="{{ route('auction.return', $item->id) }}" class="return-form">
                                                    @csrf
                                                    <button type="submit"
                                                        class="list-btn return-btn @if($item->trade_locked_until && \Carbon\Carbon::parse($item->trade_locked_until)->gt(now())) disabled @endif"
                                                        onclick="return confirm('Are you sure you want to return this item to your inventory?')"
                                                        @if($item->trade_locked_until && \Carbon\Carbon::parse($item->trade_locked_until)->gt(now())) disabled @endif>
                                                        <i class="fas fa-undo"></i>
                                                        @if($item->trade_locked_until && \Carbon\Carbon::parse($item->trade_locked_until)->gt(now()))
                                                            Trade Locked
                                                        @else
                                                            Cancel Listing
                                                        @endif
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <!-- Block CRUD when there's already a highest bidder -->
                                            <div class="bid-locked">
                                                <i class="fas fa-gavel"></i> 
                                                <strong>Bidding In Progress</strong>
                                                <p>This item has active bids and cannot be modified.</p>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="fas fa-store-slash empty-icon"></i>
                                <h3>No Active Listings</h3>
                                <p>You don't have any active listings. List items from your inventory to start selling!</p>
                                <a href="{{ route('steam.inventory') }}" class="btn">
                                    <i class="fas fa-box-open"></i> View Inventory
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Inactive Listings -->
                <div id="inactive" class="listing-section hidden">
                    <div class="listing-header">
                        <h2 class="section-title">Inactive Listings</h2>
                        <div class="total-items-container">
                            <div class="total-items-badge">
                                <i class="fas fa-clock"></i>
                                <span class="total-count">{{ $inactiveItems->count() }}</span>
                                <span class="total-label">items</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="inventory-container">
                        @if($inactiveItems->count() > 0)
                            <div class="inventory-grid">
                                @foreach($inactiveItems as $item)
                                    @php
                                        $steamUrls = [
                                            "https://steamcommunity-a.akamaihd.net/economy/image/{$item->icon_url}",
                                            "https://community.cloudflare.steamstatic.com/economy/image/{$item->icon_url}",
                                            "https://steamcdn-a.akamaihd.net/economy/image/{$item->icon_url}"
                                        ];
                                        $games = [
                                            730 => 'CS2',
                                            570 => 'Dota 2'
                                        ];
                                    @endphp

                                    <div class="item-card inactive">
                                        <div class="inactive-overlay">
                                            <i class="fas fa-ban"></i>
                                            <span>Inactive</span>
                                        </div>
                                        <img 
                                            src="{{ $steamUrls[0] }}"
                                            alt="{{ $item->name }}"
                                            class="item-image"
                                            data-fallback1="{{ $steamUrls[1] }}"
                                            data-fallback2="{{ $steamUrls[2] }}"
                                            onerror="handleImageError(this)"
                                        >
                                        <h3 class="item-name">{{ $item->name }}</h3>
                                        <span class="item-game">{{ $games[$item->appid] ?? 'Unknown Game' }}</span>

                                        <div class="item-details">
                                            <div class="detail-row">
                                                <span class="detail-label">Starting Bid:</span>
                                                <span class="detail-value">{{ number_format($item->starting_bid ?? 0) }} GSCoins</span>
                                            </div>
                                            <div class="detail-row">
                                                <span class="detail-label">Status:</span>
                                                <span class="detail-value status-{{ $item->bot_status }}">
                                                    <i class="status-icon fas fa-times"></i>
                                                    {{ ucfirst($item->bot_status) }}
                                                </span>
                                            </div>

                                            @if($item->trade_locked_until)
                                                <div class="detail-row">
                                                    <span class="detail-label">Trade Lock:</span>
                                                    <span class="detail-value trade-lock">
                                                        <i class="fas fa-lock"></i>
                                                        {{ \Carbon\Carbon::parse($item->trade_locked_until)->format('M j, Y H:i') }}
                                                    </span>
                                                </div>
                                            @endif
                                                                                  <!-- Auction End Time -->
                                            @if($item->end_time)
                                                <div class="detail-row">
                                                    <span class="detail-label">End Time:</span>
                                                    <span class="detail-value">
                                                        <i class="fas fa-hourglass-end"></i>
                                                        {{ \Carbon\Carbon::parse($item->end_time)->format('M j, Y H:i') }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>

                                        <!-- ✅ Add CRUD actions (same style as Active Listings) -->
                                        <div class="item-actions">
                                            <!-- Update Bid -->
                                            <form method="POST" action="{{ route('user.auction-listings.update-starting-bid', $item->id) }}" class="bid-form">
                                                @csrf
                                                @method('PUT')
                                                <div class="form-group">
                                                    <input type="number" name="starting_bid" value="{{ $item->starting_bid }}" min="1" required class="price-input" placeholder="New starting bid">
                                                </div>
                                                <button type="submit" class="list-btn update-btn">
                                                    <i class="fas fa-sync-alt"></i> Update Bid
                                                </button>
                                            </form>

                                            <!-- Return Item -->
                                            <form method="POST" action="{{ route('auction.return', $item->id) }}" class="return-form">
                                                @csrf
                                                <button type="submit"
                                                    class="list-btn return-btn @if($item->trade_locked_until && \Carbon\Carbon::parse($item->trade_locked_until)->gt(now())) disabled @endif"
                                                    onclick="return confirm('Return this item to inventory?')"
                                                    @if($item->trade_locked_until && \Carbon\Carbon::parse($item->trade_locked_until)->gt(now())) disabled @endif>
                                                    <i class="fas fa-undo"></i>
                                                    @if($item->trade_locked_until && \Carbon\Carbon::parse($item->trade_locked_until)->gt(now()))
                                                        Trade Locked
                                                    @else
                                                        Return Item
                                                    @endif
                                                </button>
                                            </form>

                                            <!-- Relist Item -->
                                            @if($item->trade_locked_until && \Carbon\Carbon::parse($item->trade_locked_until)->gt(now()))
                                                <button class="list-btn relist-btn disabled" disabled>
                                                    <i class="fas fa-lock"></i> Trade Locked
                                                </button>
                                            @else
                                                <button class="list-btn relist-btn open-relist-modal" data-item-id="{{ $item->id }}" data-item-name="{{ $item->name }}" data-starting-bid="{{ $item->starting_bid }}">
                                                    <i class="fas fa-redo"></i> Relist Auction
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="fas fa-ban empty-icon"></i>
                                <h3>No Inactive Listings</h3>
                                <p>All your listings are currently active and available for purchase.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Processing Listings -->
                <div id="processing" class="listing-section hidden">
                    <div class="listing-header">
                        <h2 class="section-title">Processing Listings</h2>
                        <div class="total-items-container">
                            <div class="total-items-badge">
                                <i class="fas fa-spinner"></i>
                                <span class="total-count">{{ $processingItems->count() }}</span>
                                <span class="total-label">items</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="inventory-container">
                        @if($processingItems->count() > 0)
                            <div class="inventory-grid">
                                @foreach($processingItems as $item)
                                    @php
                                        $steamUrls = [
                                            "https://steamcommunity-a.akamaihd.net/economy/image/{$item->icon_url}",
                                            "https://community.cloudflare.steamstatic.com/economy/image/{$item->icon_url}",
                                            "https://steamcdn-a.akamaihd.net/economy/image/{$item->icon_url}"
                                        ];
                                    @endphp
                                    
                                    <div class="item-card processing">
                                        <div class="processing-overlay">
                                            <i class="fas fa-spinner fa-spin"></i>
                                            <span>Processing</span>
                                        </div>
                                        <img 
                                            src="{{ $steamUrls[0] }}"
                                            alt="{{ $item->name }}"
                                            class="item-image"
                                            data-fallback1="{{ $steamUrls[1] }}"
                                            data-fallback2="{{ $steamUrls[2] }}"
                                            onerror="handleImageError(this)"
                                        >
                                        <h3 class="item-name">{{ $item->name }}</h3>
                                        <span class="item-game">Processing</span>
                                        
                                        <div class="item-details">
                                            <div class="detail-row">
                                                <span class="detail-label">Status:</span>
                                                <span class="detail-value">Processing...</span>
                                            </div>
                                        </div>

                                        <div class="item-actions">
                                            <div class="processing-notice">
                                                <i class="fas fa-info-circle"></i>
                                                This item is currently being processed by the system.
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="fas fa-spinner empty-icon"></i>
                                <h3>No Items Processing</h3>
                                <p>All items are either active or inactive.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal hidden">
        <div class="modal-content success-modal">
            <div class="modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3>Success</h3>
            <p id="successMessage">Operation completed successfully.</p>
            <button class="btn" onclick="closeSuccessModal()">
                <i class="fas fa-check"></i> OK
            </button>
        </div>
    </div>

    <!-- Error Modal -->
    <div id="errorModal" class="modal hidden">
        <div class="modal-content error-modal">
            <div class="modal-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <h3>Error</h3>
            <p id="errorMessage">An error occurred.</p>
            <button class="btn" onclick="closeErrorModal()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>
    </div>

    <!-- Relist Modal -->
    <div id="relistModal" class="modal hidden">
        <div class="relist-modal-content">
            <h3>Relist Auction</h3>

            <form id="relistForm" method="POST" action="">
                @csrf
                <input type="hidden" name="item_id" id="modalItemId">

                <div class="mb-3">
                    <label class="font-semibold">Item:</label>
                    <span id="modalItemName"></span>
                </div>

                <div class="mb-4">
                    <label for="startingBid" class="font-semibold">Starting Bid (whole number):</label>
                    <input type="number" name="starting_bid" id="startingBid" 
                        class="price-input" min="1" step="1" required>
                </div>

                <!-- ✅ Auction End Time -->
                <div class="mb-4">
                    <label for="endTime" class="font-semibold">Auction End Time:</label>
                    <input type="datetime-local" name="end_time" id="endTime"
                        class="price-input" required>
                    <p class="text-xs">
                        End time must be at least 24 hours from now.
                    </p>
                </div>

                <div class="relist-modal-actions">
                    <button type="button" class="cancel-btn" id="cancelRelist">Cancel</button>
                    <button type="submit" class="submit-btn">Relist</button>
                </div>
            </form>
        </div>
    </div>

<script>
    // Section toggle functionality
    function showSection(section, btn) {
        document.querySelectorAll('.listing-section').forEach(s => s.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById(section).classList.remove('hidden');
        btn.classList.add('active');
    }

    // Handle Steam image fallback
    function handleImageError(img) {
        const fallback1 = img.getAttribute('data-fallback1');
        const fallback2 = img.getAttribute('data-fallback2');
        
        if (img.src !== fallback1 && fallback1) {
            img.src = fallback1;
        } else if (img.src !== fallback2 && fallback2) {
            img.src = fallback2;
        } else {
            img.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjE1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMWExYTFhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg==';
        }
    }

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

    function showErrorModal(message) {
        if (message) {
            document.getElementById('errorMessage').textContent = message;
        }
        document.getElementById('errorModal').classList.remove('hidden');
    }

    function closeErrorModal() {
        document.getElementById('errorModal').classList.add('hidden');
    }

    // Close modals when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeSuccessModal();
            closeErrorModal();
            document.getElementById('relistModal').classList.add('hidden');
        }
    });

    // Escape key to close modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeSuccessModal();
            closeErrorModal();
            document.getElementById('relistModal').classList.add('hidden');
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM loaded - initializing auction listings page');

        /* ==========================
           ✅ 1. Bids Update System
        ========================== */
        document.querySelectorAll('.bid-form').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';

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
                        showSuccessModal(data.message || 'Starting bid updated successfully!');
                        const bidDisplay = this.closest('.item-card').querySelector('.detail-value');
                        if (bidDisplay) {
                            bidDisplay.textContent = formData.get('starting_bid') + ' GSCoins';
                        }
                    } else {
                        showErrorModal(data.message || 'Failed to update starting bid.');
                    }
                } catch (error) {
                    console.error('Error updating starting bid:', error);
                    showErrorModal('Network error.');
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            });
        });

        /* ==========================
           ✅ 2. Return Item System
        ========================== */
        document.querySelectorAll('.return-form').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                if (this.querySelector('button[type="submit"]').disabled) return;
                if (!confirm('Are you sure you want to return this item to your inventory?')) return;

                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;

                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Returning...';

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
                        showSuccessModal(data.message || 'Item returned successfully!');
                        setTimeout(() => {
                            this.closest('.item-card').remove();
                        }, 1500);
                    } else {
                        showErrorModal(data.message || 'Failed to return item.');
                    }
                } catch (error) {
                    console.error('Error returning item:', error);
                    showErrorModal('Network error.');
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            });
        });

        /* ==========================
        ✅ 3. Relist Modal System
        ========================== */
        const relistModal = document.getElementById('relistModal');
        const cancelRelist = document.getElementById('cancelRelist');
        const relistForm = document.getElementById('relistForm');
        const modalItemId = document.getElementById('modalItemId');
        const modalItemName = document.getElementById('modalItemName');
        const modalStartingBid = document.getElementById('startingBid');
        const modalEndTime = document.getElementById('endTime'); // ✅ NEW

        // ✅ Open modal with item data
        document.querySelectorAll('.open-relist-modal').forEach(btn => {
            btn.addEventListener('click', function() {
                modalItemId.value = this.getAttribute('data-item-id');
                modalItemName.textContent = this.getAttribute('data-item-name');
                modalStartingBid.value = this.getAttribute('data-starting-bid');

                // ✅ Set minimum end time (24 hours from now)
                const now = new Date();
                const minEnd = new Date(now.getTime() + 24 * 60 * 60 * 1000);
                const formatted = minEnd.toISOString().slice(0, 16);

                modalEndTime.min = formatted; // Prevent choosing <1 day
                modalEndTime.value = formatted; // Auto-fill default

                relistForm.action = `/user/auction/relist/${modalItemId.value}`;
                relistModal.classList.remove('hidden');
            });
        });

        // ✅ Close modal
        cancelRelist.addEventListener('click', () => {
            relistModal.classList.add('hidden');
        });

        // ✅ Prevent non-numeric bids
        modalStartingBid.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
</script>
</body>
</html>