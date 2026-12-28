<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>GameStuff Inventory - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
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

        .header-logo {
            flex: 0 0 auto;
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
            justify-content: center;
            gap: 12px;
            margin-bottom: 30px;
            flex-wrap: wrap;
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

        /* Tradeability Tabs */
        .tradeability-tabs {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin: 30px 0;
            flex-wrap: wrap;
        }

        .tradeability-tab {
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
            font-size: 0.9rem;
        }

        .tradeability-tab:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .tradeability-tab.active {
            background: var(--success);
            color: white;
            border-color: var(--success);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .tradeability-tab i {
            font-size: 1rem;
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

        .search-container {
            flex: 1;
            max-width: 600px;
        }

        .search-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-input {
            width: 100%;
            padding: 14px 50px 14px 20px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-size: 0.95rem;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .search-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .clear-search-btn {
            position: absolute;
            right: 45px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .clear-search-btn:hover {
            color: var(--danger);
            background: rgba(217, 85, 79, 0.1);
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
            font-size: 1.25rem;
            font-weight: 700;
        }

        .total-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .search-indicator {
            font-size: 0.8em;
            color: var(--text-muted);
            margin-left: 8px;
            font-style: italic;
        }

        /* Inventory Container */
        .inventory-container {
            background: rgba(42, 39, 48, 0.3);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .inventory-container::before {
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

        .inventory-container:hover::before {
            opacity: 1;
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
            min-height: 280px;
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
            flex-shrink: 0;
        }

        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: auto;
            text-align: center;
            width: 100%;
        }

        .status-available {
            background: rgba(40, 167, 69, 0.2);
            color: var(--success);
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        .status-sold {
            background: rgba(217, 83, 79, 0.2);
            color: var(--danger);
            border: 1px solid rgba(217, 83, 79, 0.3);
        }

        .status-trade-locked {
            background: rgba(255, 193, 7, 0.2);
            color: var(--warning);
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            grid-column: 1 / -1;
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

        /* Item Modal */
        .modal-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 24px;
        }

        .modal-image {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border-radius: var(--radius-sm);
            background: var(--card-bg-light);
            padding: 8px;
        }

        .modal-title h3 {
            font-family: 'Torus', sans-serif;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 8px;
            font-size: 1.3rem;
        }

        .game-badge {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(92, 68, 169, 0.1);
            color: var(--accent);
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .modal-details {
            margin-bottom: 24px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 12px;
            align-items: flex-start;
        }

        .detail-label {
            font-weight: 600;
            color: var(--text-light);
            min-width: 140px;
        }

        .detail-value {
            color: var(--text);
            flex: 1;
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

            .controls-row {
                flex-direction: column;
                align-items: stretch;
                gap: 16px;
            }

            .search-container {
                max-width: none;
            }

            .total-items-container {
                align-self: center;
            }

            .inventory-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 20px;
            }

            .modal-content {
                padding: 28px;
                margin: 1rem;
            }

            .modal-header {
                flex-direction: column;
                text-align: center;
                gap: 16px;
            }

            .game-tabs, .tradeability-tabs {
                flex-direction: column;
                align-items: stretch;
            }

            .tab-btn, .tradeability-tab {
                justify-content: center;
            }

            .item-card {
                min-height: 260px;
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
                min-height: 240px;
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
                    <h1>Admin Inventory</h1>
                </div>

                <!-- Navigation Actions -->
                <div class="header-actions">
                    <a href="{{ route('admin.dashboard') }}" class="nav-btn">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Manage and monitor all platform items</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            <div id="inventoryContent">
                <!-- Game Filter Tabs -->
                <nav class="game-tabs">
                    <button class="tab-btn active" id="marketTabBtn">
                        <i class="fas fa-store"></i> Market Items
                    </button>
                    <button class="tab-btn" id="auctionTabBtn">
                        <i class="fas fa-gavel"></i> Auction Items
                    </button>
                </nav>

                <!-- Search and Info Section -->
                <section class="controls-section">
                    <div class="controls-row">
                        <!-- Search Box -->
                        <div class="search-container">
                            <form id="searchForm" method="GET" action="{{ request()->url() }}">
                                <div class="search-box">
                                    <i class="fas fa-search search-icon"></i>
                                    <input type="text" name="search" id="inventorySearch" 
                                           placeholder="Search items by name..." class="search-input" 
                                           value="{{ request('search') }}">
                                    <button type="button" id="clearSearch" 
                                            class="clear-search-btn {{ request('search') ? '' : 'hidden' }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <input type="hidden" name="type" value="market" id="typeInput">
                                </div>
                            </form>
                        </div>

                        <!-- Total Items -->
                        <div class="total-items-container">
                            <div class="total-items-badge">
                                <i class="fas fa-box-open"></i>
                                <span class="total-count" id="totalCount">
                                    {{ count($marketTradeable) + count($marketNonTradeable) + count($auctionTradeable) + count($auctionNonTradeable) }}
                                </span>
                                <span class="total-label">items</span>
                                @if(request('search'))
                                    <span class="search-indicator">"{{ request('search') }}"</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Inventory Container -->
                <section class="inventory-container">
                    <!-- Market Section -->
                    <div id="marketSection">
                        <!-- Tradeability Tabs -->
                        <nav class="tradeability-tabs">
                            <button class="tradeability-tab active" id="marketTradeableBtn">
                                <i class="fas fa-check-circle"></i> Tradeable
                            </button>
                            <button class="tradeability-tab" id="marketNonTradeableBtn">
                                <i class="fas fa-ban"></i> Non-Tradeable
                            </button>
                        </nav>

                        <div id="marketTradeable" class="inventory-grid">
                            @forelse($marketTradeable as $item)
                                @php
                                    // Construct the Steam image URL like in the working user inventory
                                    $iconUrl = 'https://steamcommunity-a.akamaihd.net/economy/image/' . $item->icon_url . '/100x100';
                                @endphp
                                <article class="item-card" onclick="openItemModal({{ $item }})">
                                    <img src="{{ $iconUrl }}" alt="{{ $item->name }}" class="item-image"
                                        onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23181818\'/><text x=\'50\' y=\'55\' font-family=\'Arial\' font-size=\'10\' fill=\'%23999\' text-anchor=\'middle\'>No Image</text></svg>'">
                                    <h3 class="item-name">{{ $item->name }}</h3>
                                    <span class="item-game">AppID: {{ $item->appid }}</span>

                                    @php
                                        $isAvailable = !$item->trade_locked_until || \Carbon\Carbon::parse($item->trade_locked_until)->lessThanOrEqualTo(now());
                                    @endphp

                                    <div class="status-badge {{ $item->is_sold ? 'status-sold' : ($isAvailable ? 'status-available' : 'status-trade-locked') }}">
                                        {{ $item->is_sold ? 'SOLD' : ($isAvailable ? 'AVAILABLE' : 'LOCKED') }}
                                    </div>
                                </article>
                            @empty
                                <div class="empty-state">
                                    <i class="fas fa-box-open"></i>
                                    <h3>No Tradeable Market Items</h3>
                                    <p>No tradeable market items found in the system.</p>
                                </div>
                            @endforelse
                        </div>

                        <div id="marketNonTradeable" class="inventory-grid hidden">
                            @forelse($marketNonTradeable as $item)
                                @php
                                    // Construct the Steam image URL like in the working user inventory
                                    $iconUrl = 'https://steamcommunity-a.akamaihd.net/economy/image/' . $item->icon_url . '/100x100';
                                @endphp
                                <article class="item-card" onclick="openItemModal({{ $item }})">
                                    <img src="{{ $iconUrl }}" alt="{{ $item->name }}" class="item-image"
                                        onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23181818\'/><text x=\'50\' y=\'55\' font-family=\'Arial\' font-size=\'10\' fill=\'%23999\' text-anchor=\'middle\'>No Image</text></svg>'">
                                    <h3 class="item-name">{{ $item->name }}</h3>
                                    <span class="item-game">AppID: {{ $item->appid }}</span>

                                    @php
                                        $isAvailable = !$item->trade_locked_until || \Carbon\Carbon::parse($item->trade_locked_until)->lessThanOrEqualTo(now());
                                    @endphp

                                    <div class="status-badge {{ $item->is_sold ? 'status-sold' : ($isAvailable ? 'status-available' : 'status-trade-locked') }}">
                                        {{ $item->is_sold ? 'SOLD' : ($isAvailable ? 'AVAILABLE' : 'LOCKED') }}
                                    </div>
                                </article>
                            @empty
                                <div class="empty-state">
                                    <i class="fas fa-box-open"></i>
                                    <h3>No Non-Tradeable Market Items</h3>
                                    <p>No non-tradeable market items found in the system.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Auction Section -->
                    <div id="auctionSection" class="hidden">
                        <!-- Tradeability Tabs -->
                        <nav class="tradeability-tabs">
                            <button class="tradeability-tab active" id="auctionTradeableBtn">
                                <i class="fas fa-check-circle"></i> Tradeable
                            </button>
                            <button class="tradeability-tab" id="auctionNonTradeableBtn">
                                <i class="fas fa-ban"></i> Non-Tradeable
                            </button>
                        </nav>

                        <div id="auctionTradeable" class="inventory-grid">
                            @forelse($auctionTradeable as $item)
                                @php
                                    // Construct the Steam image URL like in the working user inventory
                                    $iconUrl = 'https://steamcommunity-a.akamaihd.net/economy/image/' . $item->icon_url . '/100x100';
                                @endphp
                                <article class="item-card" onclick="openItemModal({{ $item }})">
                                    <img src="{{ $iconUrl }}" alt="{{ $item->name }}" class="item-image"
                                        onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23181818\'/><text x=\'50\' y=\'55\' font-family=\'Arial\' font-size=\'10\' fill=\'%23999\' text-anchor=\'middle\'>No Image</text></svg>'">
                                    <h3 class="item-name">{{ $item->name }}</h3>
                                    <span class="item-game">AppID: {{ $item->appid }}</span>

                                    @php
                                        $isAvailable = !$item->trade_locked_until || \Carbon\Carbon::parse($item->trade_locked_until)->lessThanOrEqualTo(now());
                                    @endphp

                                    <div class="status-badge {{ $item->is_sold ? 'status-sold' : ($item->listing_status == 1 && $isAvailable ? 'status-available' : 'status-trade-locked') }}">
                                        {{ $item->is_sold ? 'SOLD' : ($item->listing_status == 1 && $isAvailable ? 'ACTIVE' : 'INACTIVE') }}
                                    </div>
                                </article>
                            @empty
                                <div class="empty-state">
                                    <i class="fas fa-gavel"></i>
                                    <h3>No Tradeable Auction Items</h3>
                                    <p>No tradeable auction items found in the system.</p>
                                </div>
                            @endforelse
                        </div>

                        <div id="auctionNonTradeable" class="inventory-grid hidden">
                            @forelse($auctionNonTradeable as $item)
                                @php
                                    // Construct the Steam image URL like in the working user inventory
                                    $iconUrl = 'https://steamcommunity-a.akamaihd.net/economy/image/' . $item->icon_url . '/100x100';
                                @endphp
                                <article class="item-card" onclick="openItemModal({{ $item }})">
                                    <img src="{{ $iconUrl }}" alt="{{ $item->name }}" class="item-image"
                                        onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23181818\'/><text x=\'50\' y=\'55\' font-family=\'Arial\' font-size=\'10\' fill=\'%23999\' text-anchor=\'middle\'>No Image</text></svg>'">
                                    <h3 class="item-name">{{ $item->name }}</h3>
                                    <span class="item-game">AppID: {{ $item->appid }}</span>

                                    @php
                                        $isAvailable = !$item->trade_locked_until || \Carbon\Carbon::parse($item->trade_locked_until)->lessThanOrEqualTo(now());
                                    @endphp

                                    <div class="status-badge {{ $item->is_sold ? 'status-sold' : ($item->listing_status == 1 && $isAvailable ? 'status-available' : 'status-trade-locked') }}">
                                        {{ $item->is_sold ? 'SOLD' : ($item->listing_status == 1 && $isAvailable ? 'ACTIVE' : 'INACTIVE') }}
                                    </div>
                                </article>
                            @empty
                                <div class="empty-state">
                                    <i class="fas fa-gavel"></i>
                                    <h3>No Non-Tradeable Auction Items</h3>
                                    <p>No non-tradeable auction items found in the system.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Item Modal -->
    <div id="itemModal" class="modal hidden">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="modal-header">
                <img id="modalImage" src="" alt="Item Image" class="modal-image" />
                <div class="modal-title">
                    <h3 id="modalName"></h3>
                    <span class="game-badge" id="modalGame"></span>
                </div>
            </div>

            <div class="modal-details">
                <div class="detail-row">
                    <span class="detail-label">ID:</span>
                    <span class="detail-value" id="modalId"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Steam Asset ID:</span>
                    <span class="detail-value" id="modalSteamAssetId"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Class ID:</span>
                    <span class="detail-value" id="modalClassId"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Instance ID:</span>
                    <span class="detail-value" id="modalInstanceId"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Bot Status:</span>
                    <span class="detail-value" id="modalBotStatus"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value" id="modalStatus"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Price:</span>
                    <span class="detail-value" id="modalPrice"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Listed By:</span>
                    <span class="detail-value" id="modalLister"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Created At:</span>
                    <span class="detail-value" id="modalCreatedAt"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Updated At:</span>
                    <span class="detail-value" id="modalUpdatedAt"></span>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/escape-html.js') }}"></script>
    <script>
        // Tab functionality
        const marketTabBtn = document.getElementById('marketTabBtn');
        const auctionTabBtn = document.getElementById('auctionTabBtn');
        const marketSection = document.getElementById('marketSection');
        const auctionSection = document.getElementById('auctionSection');
        const typeInput = document.getElementById('typeInput');

        marketTabBtn.addEventListener('click', () => {
            marketSection.classList.remove('hidden');
            auctionSection.classList.add('hidden');
            marketTabBtn.classList.add('active');
            auctionTabBtn.classList.remove('active');
            typeInput.value = 'market';
        });

        auctionTabBtn.addEventListener('click', () => {
            auctionSection.classList.remove('hidden');
            marketSection.classList.add('hidden');
            auctionTabBtn.classList.add('active');
            marketTabBtn.classList.remove('active');
            typeInput.value = 'auction';
        });

        // Market tradeability toggle
        const marketTradeableBtn = document.getElementById('marketTradeableBtn');
        const marketNonTradeableBtn = document.getElementById('marketNonTradeableBtn');
        const marketTradeable = document.getElementById('marketTradeable');
        const marketNonTradeable = document.getElementById('marketNonTradeable');

        marketTradeableBtn.addEventListener('click', () => {
            marketTradeable.classList.remove('hidden');
            marketNonTradeable.classList.add('hidden');
            marketTradeableBtn.classList.add('active');
            marketNonTradeableBtn.classList.remove('active');
        });

        marketNonTradeableBtn.addEventListener('click', () => {
            marketNonTradeable.classList.remove('hidden');
            marketTradeable.classList.add('hidden');
            marketNonTradeableBtn.classList.add('active');
            marketTradeableBtn.classList.remove('active');
        });

        // Auction tradeability toggle
        const auctionTradeableBtn = document.getElementById('auctionTradeableBtn');
        const auctionNonTradeableBtn = document.getElementById('auctionNonTradeableBtn');
        const auctionTradeable = document.getElementById('auctionTradeable');
        const auctionNonTradeable = document.getElementById('auctionNonTradeable');

        auctionTradeableBtn.addEventListener('click', () => {
            auctionTradeable.classList.remove('hidden');
            auctionNonTradeable.classList.add('hidden');
            auctionTradeableBtn.classList.add('active');
            auctionNonTradeableBtn.classList.remove('active');
        });

        auctionNonTradeableBtn.addEventListener('click', () => {
            auctionNonTradeable.classList.remove('hidden');
            auctionTradeable.classList.add('hidden');
            auctionNonTradeableBtn.classList.add('active');
            auctionTradeableBtn.classList.remove('active');
        });

        // Search functionality with real-time filtering
        const searchForm = document.getElementById('searchForm');
        const searchInput = document.getElementById('inventorySearch');
        const clearSearchBtn = document.getElementById('clearSearch');

        if (searchForm && searchInput && clearSearchBtn) {
            // Prevent form submission
            searchForm.addEventListener('submit', function(e) {
                e.preventDefault();
            });

            // Real-time search filtering
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.trim().toLowerCase();
                
                // Show/hide clear button
                if (searchTerm.length > 0) {
                    clearSearchBtn.classList.remove('hidden');
                } else {
                    clearSearchBtn.classList.add('hidden');
                }
                
                // Filter items
                filterItems(searchTerm);
            });

            // Clear search functionality
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                clearSearchBtn.classList.add('hidden');
                filterItems(''); // Reset filter
            });

            // Escape key to clear search
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    searchInput.value = '';
                    clearSearchBtn.classList.add('hidden');
                    filterItems(''); // Reset filter
                }
            });
        }

        function filterItems(searchTerm) {
            const allItems = document.querySelectorAll('.item-card');
            let visibleItems = 0;
            
            allItems.forEach(item => {
                const itemName = item.querySelector('.item-name').textContent.toLowerCase();
                const itemGame = item.querySelector('.item-game').textContent.toLowerCase();
                
                // Check if item matches search term in name or game
                if (itemName.includes(searchTerm) || itemGame.includes(searchTerm)) {
                    item.style.display = 'flex';
                    visibleItems++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Update total count display
            const totalCount = document.getElementById('totalCount');
            if (totalCount) {
                totalCount.textContent = visibleItems;
            }
            
            // Show/hide empty states
            const emptyStates = document.querySelectorAll('.empty-state');
            emptyStates.forEach(emptyState => {
                const parentGrid = emptyState.closest('.inventory-grid');
                const visibleItemsInGrid = Array.from(parentGrid.querySelectorAll('.item-card')).filter(item => 
                    item.style.display !== 'none'
                ).length;
                
                if (visibleItemsInGrid === 0 && searchTerm) {
                    emptyState.style.display = 'block';
                    emptyState.innerHTML = `
                        <i class="fas fa-search"></i>
                        <h3>No items found</h3>
                        <p>No items match your search for "${escapeHtml(searchTerm)}". Try different keywords.</p>
                    `;
                } else if (visibleItemsInGrid === 0) {
                    emptyState.style.display = 'block';
                } else {
                    emptyState.style.display = 'none';
                }
            });
        }

        function openItemModal(item) {
            const modal = document.getElementById('itemModal');
            const iconUrl = 'https://steamcommunity-a.akamaihd.net/economy/image/' + item.icon_url + '/100x100';
            
            document.getElementById('modalImage').src = iconUrl;
            document.getElementById('modalName').textContent = item.name;
            document.getElementById('modalGame').textContent = 'AppID: ' + item.appid;
            document.getElementById('modalId').textContent = item.id;
            document.getElementById('modalSteamAssetId').textContent = item.steam_asset_id;
            document.getElementById('modalClassId').textContent = item.classid;
            document.getElementById('modalInstanceId').textContent = item.instanceid;
            document.getElementById('modalBotStatus').textContent = item.bot_status
                ? item.bot_status.charAt(0).toUpperCase() + item.bot_status.slice(1)
                : 'Unknown';

            // ✅ Trade lock + bot status check
            const now = new Date();
            const tradeLockDate = item.trade_locked_until ? new Date(item.trade_locked_until) : null;

            let statusText = 'Unknown';
            if (item.bot_status === 'holding' && tradeLockDate && tradeLockDate <= now) {
                statusText = 'Available';
            } else if (item.is_sold !== undefined) {
                statusText = item.is_sold ? 'SOLD' : 'AVAILABLE';
            } else if (item.listing_status !== undefined) {
                statusText = item.is_sold
                    ? 'SOLD'
                    : (item.listing_status == 1 ? 'ACTIVE' : 'INACTIVE');
            }

            document.getElementById('modalStatus').textContent = statusText;

            // ✅ Show lister username + ID
            let listerName = 'Unknown';
            let listerId = item.user_id ? item.user_id : 'N/A';

            if (item.user && item.user.username) {
                listerName = item.user.username;
                listerId = item.user.id ?? listerId;
            } else if (item.username) {
                listerName = item.username;
            }

            document.getElementById('modalLister').textContent = `${listerName} (ID: ${listerId})`;

            // ✅ Price handling
            if (item.price !== undefined) {
                document.getElementById('modalPrice').textContent = item.price + ' GSCoins';
            } else if (item.starting_bid !== undefined) {
                document.getElementById('modalPrice').textContent = 'Starting Bid: ' + item.starting_bid + ' GSCoins';
            }

            document.getElementById('modalCreatedAt').textContent = item.created_at;
            document.getElementById('modalUpdatedAt').textContent = item.updated_at;

            modal.classList.remove('hidden');
        }

        function closeModal() {
            const modal = document.getElementById('itemModal');
            modal.classList.add('hidden');
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                closeModal();
            }
        });

        // Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>