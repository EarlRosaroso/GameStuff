<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GameStuff - User Dashboard</title>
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

        /* Navigation Section */
        .nav-section {
            margin-bottom: 30px;
            margin-top: 30px;
        }

        .nav-row {
            display: flex;
            gap: 12px;
            margin-bottom: 15px;
            flex-wrap: wrap;
            justify-content: center;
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

        .nav-btn.active {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        /* Search Section */
        .search-section {
            margin-bottom: 30px;
            display: flex;
            justify-content: center;
        }

        .search-container {
            position: relative;
            max-width: 600px;
            width: 100%;
        }

        .search-box {
            width: 100%;
            padding: 14px 50px 14px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-size: 0.95rem;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
        }

        .search-box:focus {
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

        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-top: none;
            border-radius: 0 0 var(--radius) var(--radius);
            box-shadow: var(--shadow-lg);
            z-index: 10;
            display: none;
        }

        .result-item {
            padding: 12px 20px;
            cursor: pointer;
            transition: var(--transition);
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .result-item:hover {
            background: var(--card-bg-light);
            color: var(--primary);
        }

        .result-item:last-child {
            border-bottom: none;
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 40px;
            margin-bottom: 40px;
        }

        .listing-section {
            display: none;
        }

        .listing-section.active {
            display: block;
        }

        .listing-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .section-title {
            font-family: 'Torus', sans-serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--text);
            margin: 0;
            letter-spacing: -0.5px;
        }

        .recommendation-summary {
            padding: 16px 20px;
            background: rgba(92, 68, 169, 0.08);
            border-left: 3px solid var(--accent);
            border-radius: var(--radius-sm);
            margin-bottom: 24px;
            color: var(--text);
            font-size: 0.95rem;
            line-height: 1.5;
        }

        /* Items Grid */
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 24px;
            margin-bottom: 0;
        }

        .item-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 450px;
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
            height: 160px;
            object-fit: contain;
            margin-bottom: 20px;
            border-radius: var(--radius-sm);
            background: var(--card-bg-light);
            flex-shrink: 0;
            padding: 10px;
        }

        .item-name {
            font-family: 'Torus', sans-serif;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--text);
            font-size: 1.1rem;
            line-height: 1.3;
            flex-shrink: 0;
            min-height: 2.8em;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .item-details {
            margin-bottom: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .item-detail {
            margin-bottom: 0;
            font-size: 0.9rem;
            color: var(--text-muted);
            line-height: 1.5;
            flex-shrink: 0;
        }

        .item-detail strong {
            color: var(--text-light);
            font-weight: 600;
        }

        .item-price {
            color: var(--primary);
            font-weight: 700;
            font-size: 1rem;
        }

        .item-listed-by a {
            color: var(--primary);
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
            font-weight: 500;
        }

        .item-listed-by a:hover {
            color: var(--accent);
        }

        .item-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: auto;
            flex-shrink: 0;
            padding-top: 16px;
        }

        .view-item-btn {
            display: inline-block;
            padding: 13px 24px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: var(--radius);
            transition: var(--transition);
            font-weight: 600;
            text-align: center;
            font-size: 0.95rem;
            width: 100%;
            border: none;
            cursor: pointer;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .view-item-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        /* Filter Styles */
        .filter-section {
            display: block !important;
            background: none !important;
            border: none !important;
            padding: 0 !important;
            position: static !important;
        }

        .filter-modal-btn {
            display: flex !important;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.95rem;
        }

        .filter-modal-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .filter-group {
            margin-bottom: 24px;
        }

        .filter-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.95rem;
        }

        .filter-select,
        .filter-input {
            width: 100%;
            padding: 12px 16px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 0.95rem;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
        }

        .filter-select:focus,
        .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .price-range-container {
            display: flex;
            gap: 12px;
        }

        .filter-modal-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        .apply-filters-btn {
            flex: 1;
            padding: 13px 24px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .apply-filters-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .apply-filters-btn.secondary {
            background: var(--card-bg-light);
            color: var(--text);
            border: 1px solid var(--border);
            box-shadow: none;
        }

        .apply-filters-btn.secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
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

        .empty-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
        }

        .empty-description {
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

        #marketFilterModal .modal-content,
        #auctionFilterModal .modal-content {
            text-align: left;
            max-width: 450px;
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
            .items-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }
            
            .listing-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }

            .section-title {
                font-size: 1.6rem;
            }

            .items-grid {
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
                gap: 20px;
            }

            .modal-buttons {
                flex-direction: column;
            }

            .filter-modal-actions {
                flex-direction: column;
            }

            .apply-filters-btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .container {
                padding: 0;
            }

            .section-title {
                font-size: 1.4rem;
            }

            .items-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .item-card {
                padding: 20px;
            }

            .modal-content {
                padding: 28px;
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
    <div class="container">
        <!-- Header Section -->
        <x-header />

        <!-- Navigation Section -->
        <div class="nav-section">
            <!-- First row of buttons - centered -->
            <div class="nav-row nav-row-centered">
                <button class="nav-btn" id="recommended-button" onclick="selectList('recommended')">
                    <i class="fas fa-magic"></i> Recommended Items
                </button>
                <button class="nav-btn active" id="listed-button" onclick="selectList('listed')">
                    <i class="fas fa-tags"></i> Market Items
                </button>
                <button class="nav-btn" id="auctions-button" onclick="selectList('auction')">
                    <i class="fas fa-gavel"></i> Auction Items
                </button>
            </div>
        </div>

        <!-- Search Section - Centered -->
        <div class="search-section search-section-centered">
            <div class="search-container">
                <input type="text" class="search-box" id="searchBox" placeholder="Search for items, games, or users..." />
                <i class="fas fa-search search-icon"></i>
                <div class="search-results" id="searchResults"></div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Recommended Items Section -->
            <div id="recommended" class="listing-section">
                <div class="listing-header">
                    <h2 class="section-title">AI Recommended Items</h2>
                </div>

                @if (!empty($summary))
                    <div class="recommendation-summary">
                        <p>{{ $summary }}</p>
                    </div>
                @endif

                <div class="items-grid" id="recommendedItemsContainer">
                    @forelse ($RecommendedItems as $item)
                        <div class="item-card" 
                            data-appid="{{ $item->appid }}" 
                            data-price="{{ $item->price }}" 
                            data-name="{{ strtolower($item->name) }}" 
                            data-created="{{ $item->created_at->timestamp }}">

                            @php
                                $steamUrls = [
                                    "https://steamcommunity-a.akamaihd.net/economy/image/" . ($item->icon_url ?? ''),
                                    "https://community.cloudflare.steamstatic.com/economy/image/" . ($item->icon_url ?? ''),
                                    "http://cdn.steamcommunity.com/economy/image/" . ($item->icon_url ?? ''),
                                    $item->full_icon_url
                                ];

                                $games = [
                                    570 => 'Dota 2',
                                    730 => 'Counter-Strike 2',
                                ];
                            @endphp

                            <img src="{{ $steamUrls[0] }}" 
                                alt="{{ $item->name }} Icon" 
                                class="item-image"
                                data-fallback1="{{ $steamUrls[1] }}"
                                data-fallback2="{{ $steamUrls[2] }}"
                                data-fallback3="{{ $steamUrls[3] }}"
                                onerror="handleImageError(this)" />

                            <h3 class="item-name">{{ $item->name }}</h3>

                            <div class="item-details">
                                <p class="item-detail"><strong>Game:</strong> {{ $games[$item->appid] ?? 'Unknown Game' }}</p>
                                
                                <!-- START: CONDITIONAL PRICE/STARTING BID LOGIC -->
                                <p class="item-detail item-price">
                                    <strong>{{ $item->type === 'auction' ? 'Starting Bid' : 'Price' }}:</strong>
                                    {{ number_format($item->type === 'auction' ? $item->starting_bid : $item->price) }} GSCoins
                                </p>
                                <!-- END: CONDITIONAL PRICE/STARTING BID LOGIC -->

                                <p class="item-detail">Listed on: {{ $item->trade_locked_until ? $item->trade_locked_until->format('F j, Y, g:i a') : 'N/A' }}</p>
                                <p class="item-detail item-listed-by">
                                    Listed by: 
                                    <a href="{{ route('profile.public', $item->user->username) }}" style="color: var(--primary); text-decoration: none;">
                                        {{ $item->user->username }}
                                    </a>
                                </p>
                            </div>

                            <div class="item-actions">
                                <a href="{{ route('user.view-item', [
                                    'appid' => $item->appid,
                                    'classid' => $item->classid,
                                    'instanceid' => $item->instanceid,
                                    'assetid' => $item->steam_asset_id,
                                ]) }}" class="view-item-btn">
                                    View Item
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i class="fas fa-magic empty-icon"></i>
                            <h3 class="empty-title">No Recommendations Yet</h3>
                            <p class="empty-description">Your AI recommendations will appear here once ready.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Market Items Section -->
            <div id="listed" class="listing-section active">
                <!-- Filter Header for Market Items -->
                <div class="listing-header">
                    <h2 class="section-title">Market Items</h2>
                    
                    <!-- Filter Modal Button -->
                    <div class="filter-section">
                        <button class="filter-modal-btn" id="marketFilterModalBtn">
                            <i class="fas fa-filter"></i> Filter Options
                        </button>
                    </div>
                </div>

                <div class="items-grid" id="marketItemsContainer">
                    @forelse ($ListedItems as $item)
                        @if ($item->status !== 'sold')
                            <div class="item-card" data-appid="{{ $item->appid }}" data-price="{{ $item->price }}" data-name="{{ strtolower($item->name) }}" data-created="{{ $item->created_at->timestamp }}">
                                @php
                                    $steamUrls = [
                                        "https://steamcommunity-a.akamaihd.net/economy/image/" . ($item->icon_url ?? ''),
                                        "https://community.cloudflare.steamstatic.com/economy/image/" . ($item->icon_url ?? ''),
                                        "http://cdn.steamcommunity.com/economy/image/" . ($item->icon_url ?? ''),
                                        $item->full_icon_url // original
                                    ];
                                @endphp

                                <img src="{{ $steamUrls[0] }}" 
                                     alt="{{ $item->name }} Icon" 
                                     class="item-image"
                                     data-fallback1="{{ $steamUrls[1] }}"
                                     data-fallback2="{{ $steamUrls[2] }}"
                                     data-fallback3="{{ $steamUrls[3] }}"
                                     onerror="handleImageError(this)" />
                                
                                <h3 class="item-name">{{ $item->name }}</h3>
                                <div class="item-details">
                                    <p class="item-detail">
                                        <strong>Game:</strong> 
                                        @php
                                            $games = [
                                                570 => 'Dota 2',
                                                7300 => 'Counter-Strike 2',
                                            ];
                                        @endphp
                                        {{ $games[$item->appid] ?? 'Unknown Game' }}
                                    </p>
                                    <p class="item-detail item-price">Price: {{ number_format($item->price) }} GSCoins</p>
                                    <p class="item-detail">Listed on: {{ $item->trade_locked_until->format('F j, Y, g:i a') }}</p>
                                    <p class="item-detail item-listed-by">
                                        Listed by: 
                                        <a href="{{ route('profile.public', $item->user->username) }}" style="color: var(--primary); text-decoration: none;">
                                            {{ $item->user->username }}
                                        </a>
                                    </p>
                                </div>
                                <div class="item-actions">
                                    <a href="{{ route('user.view-item', [
                                        'appid' => $item->appid,
                                        'classid' => $item->classid,
                                        'instanceid' => $item->instanceid,
                                        'assetid' => $item->steam_asset_id,
                                    ]) }}" class="view-item-btn">
                                        View Item
                                    </a>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="empty-state">
                            <i class="fas fa-box-open empty-icon"></i>
                            <h3 class="empty-title">No Market Items Found</h3>
                            <p class="empty-description">There are no market items available at the moment.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Auction Items Section -->
            <div id="auction" class="listing-section">
                <!-- Filter Header for Auction Items -->
                <div class="listing-header">
                    <h2 class="section-title">Auction Items</h2>
                    
                    <!-- Filter Modal Button -->
                    <div class="filter-section">
                        <button class="filter-modal-btn" id="auctionFilterModalBtn">
                            <i class="fas fa-filter"></i> Filter Options
                        </button>
                    </div>
                </div>

                <div class="items-grid" id="auctionItemsContainer">
                    @forelse ($AuctionItems as $item)
                        <div class="item-card" data-appid="{{ $item->appid }}" data-price="{{ $item->starting_bid }}" data-name="{{ strtolower($item->name) }}" data-created="{{ $item->created_at->timestamp }}">
                            @php
                                $steamUrls = [
                                    "https://steamcommunity-a.akamaihd.net/economy/image/" . ($item->icon_url ?? ''),
                                    "https://community.cloudflare.steamstatic.com/economy/image/" . ($item->icon_url ?? ''),
                                    "http://cdn.steamcommunity.com/economy/image/" . ($item->icon_url ?? ''),
                                    $item->full_icon_url // original
                                ];
                            @endphp

                            <img src="{{ $steamUrls[0] }}" 
                                 alt="{{ $item->name }} Icon" 
                                 class="item-image"
                                 data-fallback1="{{ $steamUrls[1] }}"
                                 data-fallback2="{{ $steamUrls[2] }}"
                                 data-fallback3="{{ $steamUrls[3] }}"
                                 onerror="handleImageError(this)" />
                            
                            <h3 class="item-name">{{ $item->name }}</h3>
                            <div class="item-details">
                                <p class="item-detail">
                                    <strong>Game:</strong> 
                                    @php
                                        $games = [
                                            570 => 'Dota 2',
                                            7300 => 'Counter-Strike 2',
                                        ];
                                    @endphp
                                    {{ $games[$item->appid] ?? 'Unknown Game' }}
                                </p>
                                <p class="item-detail item-price">Starting Price: {{ number_format($item->starting_bid) }} GSCoins</p>
                                <p class="item-detail">Auction ends: {{ $item->end_time ? $item->end_time->format('F j, Y, g:i a') : 'N/A' }}</p>
                                <p class="item-detail item-listed-by">
                                    Listed by: 
                                    <a href="{{ route('profile.public', $item->user->username) }}" style="color: var(--primary); text-decoration: none;">
                                        {{ $item->user->username }}
                                    </a>
                                </p>
                            </div>
                            <div class="item-actions">
                                <a href="{{ route('user.view-auction-item', [
                                    'appid' => $item->appid,
                                    'classid' => $item->classid,
                                    'instanceid' => $item->instanceid,
                                    'assetid' => $item->steam_asset_id,
                                ]) }}" class="view-item-btn">
                                    View Auction Item
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i class="fas fa-gavel empty-icon"></i>
                            <h3 class="empty-title">No Auction Items Found</h3>
                            <p class="empty-description">There are no auction items available at the moment.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Market Filter Modal -->
    <div id="marketFilterModal" class="modal hidden">
        <div class="modal-content">
            <button class="close-btn" onclick="closeMarketFilterModal()">
                <i class="fas fa-times"></i>
            </button>
            
            <h2 class="modal-title">Filter Market Items</h2>
            
            <div class="filter-modal-content">
                <div class="filter-group">
                    <label class="filter-label" for="marketGame">Game</label>
                    <select class="filter-select" id="marketGame">
                        <option value="all">All Games</option>
                        <option value="570">DOTA 2</option>
                        <option value="7300">Counter-Strike 2</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label" for="marketPriceRange">Price Range (e.g. 1-100)</label>
                    <div class="price-range-container">
                        <input type="text" class="filter-input price-range-input" id="marketPriceRange" placeholder="Min - Max" />
                    </div>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label" for="marketSortBy">Sort By</label>
                    <select class="filter-select" id="marketSortBy">
                        <option value="newest">Newest First</option>
                        <option value="price-low">Price: Low to High</option>
                        <option value="price-high">Price: High to Low</option>
                        <option value="name">Name: A to Z</option>
                    </select>
                </div>
                
                <div class="filter-modal-actions">
                    <button class="apply-filters-btn" id="marketApplyFilters" onclick="applyMarketFilters()">
                        Apply Filters
                    </button>
                    <button class="apply-filters-btn secondary" id="marketResetFilters" onclick="resetMarketFilters()">
                        Reset Filters
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Auction Filter Modal -->
    <div id="auctionFilterModal" class="modal hidden">
        <div class="modal-content">
            <button class="close-btn" onclick="closeAuctionFilterModal()">
                <i class="fas fa-times"></i>
            </button>
            
            <h2 class="modal-title">Filter Auction Items</h2>
            
            <div class="filter-modal-content">
                <div class="filter-group">
                    <label class="filter-label" for="auctionGame">Game</label>
                    <select class="filter-select" id="auctionGame">
                        <option value="all">All Games</option>
                        <option value="570">DOTA 2</option>
                        <option value="7300">Counter-Strike 2</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label" for="auctionPriceRange">Price Range (e.g. 1-100)</label>
                    <div class="price-range-container">
                        <input type="text" class="filter-input price-range-input" id="auctionPriceRange" placeholder="Min - Max" />
                    </div>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label" for="auctionSortBy">Sort By</label>
                    <select class="filter-select" id="auctionSortBy">
                        <option value="newest">Newest First</option>
                        <option value="price-low">Price: Low to High</option>
                        <option value="price-high">Price: High to Low</option>
                        <option value="name">Name: A to Z</option>
                    </select>
                </div>
                
                <div class="filter-modal-actions">
                    <button class="apply-filters-btn" id="auctionApplyFilters" onclick="applyAuctionFilters()">
                        Apply Filters
                    </button>
                    <button class="apply-filters-btn secondary" id="auctionResetFilters" onclick="resetAuctionFilters()">
                        Reset Filters
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Steam Login Prompt Modal -->
    <div id="steamLoginModal" class="modal hidden">
        <div class="modal-content modal-info">
            <div class="modal-icon">
                <i class="fab fa-steam"></i>
            </div>
            <h3>Connect Steam Account</h3>
            <p>You need to connect your Steam account before you can list items for sale.</p>
            <div class="modal-buttons">
                <button class="modal-btn primary" onclick="connectSteamAccount()">
                    <i class="fab fa-steam"></i> Connect Steam Account
                </button>
                <button class="modal-btn secondary" onclick="closeSteamLoginModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.socket.io/4.7.2/socket.io.min.js"></script>
    <script>
        // Dashboard-specific JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize filter modals
            const marketFilterBtn = document.getElementById('marketFilterModalBtn');
            const auctionFilterBtn = document.getElementById('auctionFilterModalBtn');
            
            if (marketFilterBtn) {
                marketFilterBtn.addEventListener('click', openMarketFilterModal);
            }
            
            if (auctionFilterBtn) {
                auctionFilterBtn.addEventListener('click', openAuctionFilterModal);
            }

            // Close modals when clicking outside
            document.addEventListener('click', (e) => {
                if(e.target.id === 'steamLoginModal') {
                    closeSteamLoginModal();
                }
                if(e.target.id === 'marketFilterModal') {
                    closeMarketFilterModal();
                }
                if(e.target.id === 'auctionFilterModal') {
                    closeAuctionFilterModal();
                }
            });

            // Close modals with Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeSteamLoginModal();
                    closeMarketFilterModal();
                    closeAuctionFilterModal();
                }
            });

            // Search functionality
            const searchBox = document.getElementById('searchBox');
            const searchResults = document.getElementById('searchResults');
            let searchTimeout = null;

            searchBox.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                const query = this.value.trim();

                if (query.length < 2) {
                    searchResults.style.display = 'none';
                    showAllItems();
                    return;
                }

                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 400);
            });

            // Close search results when clicking outside
            document.addEventListener('click', function(event) {
                if (!searchBox.contains(event.target) && !searchResults.contains(event.target)) {
                    searchResults.style.display = 'none';
                }
            });

            // Handle search result clicks
            searchResults.addEventListener('click', function(event) {
                if (event.target.classList.contains('result-item')) {
                    searchBox.value = event.target.textContent;
                    searchResults.style.display = 'none';
                    performSearch(event.target.textContent);
                }
            });

            // AI Search functionality
            let aiSearchTimeout = null;

            $('#searchBox').on('input', function() {
                let query = $(this).val().trim();

                if(query.length < 2) {
                    $('#results').empty();
                    $('.item-card').show();
                    clearTimeout(aiSearchTimeout);
                    return;
                }

                clearTimeout(aiSearchTimeout);

                aiSearchTimeout = setTimeout(() => {
                    $.get('http://127.0.0.1:8001/search-ai', { query: query }, function(response) {
                        console.log('🔍 AI search response:', response);

                        $('#results').empty();

                        if(response.success && response.results.length > 0){
                            response.results.forEach(item => {
                                let parts = item.search_text.split(' ');

                                const removeWords = [
                                    'Wearable', 'Back', 'Misc', 'Weapon', 'Off-Hand', 
                                    'Arms', 
                                    item.price?.toString()
                                ];
                                parts = parts.filter(word => !removeWords.includes(word));
                                parts = [...new Set(parts)];

                                let rarity = item.rarity ?? '';
                                let nameIndex = parts.findIndex(w => w === item.name.split(' ')[0]);
                                if (rarity && nameIndex >= 0) {
                                    parts.splice(parts.indexOf(rarity), 1);
                                    parts.splice(nameIndex + 1, 0, rarity);
                                }

                                $('#results').append('<div class="result-item">' + escapeHtml(parts.join(' ')) + '</div>');
                            });

                            const activeSection = $('.listing-section.active');
                            activeSection.find('.item-card').each(function() {
                                const boxName = $(this).find('.item-name').text().toLowerCase();
                                const match = response.results.some(item => 
                                    item.name.toLowerCase() === boxName || boxName.includes(item.name.toLowerCase())
                                );
                                $(this).toggle(match);
                            });

                        } else {
                            $('#results').append('<div class="result-item">No results found</div>');
                            $('.listing-section.active .item-card').hide();
                        }
                    })
                    .fail(function(err) {
                        console.error('❌ AI search request failed:', err);
                        $('#results').empty().append('<div class="result-item">Error fetching results</div>');
                        $('.item-card').show();
                    });
                }, 400);
            });
        });

        // Filter Modal functions
        function openMarketFilterModal() {
            const modal = document.getElementById('marketFilterModal');
            modal.classList.remove('hidden');
        }

        function closeMarketFilterModal() {
            const modal = document.getElementById('marketFilterModal');
            modal.classList.add('hidden');
        }

        function openAuctionFilterModal() {
            const modal = document.getElementById('auctionFilterModal');
            modal.classList.remove('hidden');
        }

        function closeAuctionFilterModal() {
            const modal = document.getElementById('auctionFilterModal');
            modal.classList.add('hidden');
        }

        // Steam login functionality
        function handleListItemClick() {
            @if(auth()->user()->steam_id)
                // User has Steam connected, proceed to inventory
                window.location.href = '{{ url('/steam/inventory') }}';
            @else
                // User doesn't have Steam connected, show prompt
                showSteamLoginModal();
            @endif
        }

        function showSteamLoginModal() {
            const modal = document.getElementById('steamLoginModal');
            modal.classList.remove('hidden');
        }

        function closeSteamLoginModal() {
            document.getElementById('steamLoginModal').classList.add('hidden');
        }

        function connectSteamAccount() {
            // Redirect to Steam login
            window.location.href = '{{ route('steam.login') }}';
        }

        // Filter functions for Market Items
        function applyMarketFilters() {
            const gameFilter = document.getElementById('marketGame').value;
            const priceRange = document.getElementById('marketPriceRange').value;
            const sortBy = document.getElementById('marketSortBy').value;
            
            console.log('Applying market filters:', { gameFilter, priceRange, sortBy });
            
            let items = Array.from(document.querySelectorAll('#marketItemsContainer .item-card'));
            let visibleItems = 0;
            
            // Apply filters
            items.forEach(item => {
                let shouldShow = true;
                
                // Game filter
                if (gameFilter !== 'all') {
                    const itemAppId = item.getAttribute('data-appid');
                    if (itemAppId !== gameFilter) {
                        shouldShow = false;
                    }
                }
                
                // Price range filter
                if (priceRange.trim() !== '') {
                    const priceRanges = priceRange.split('-').map(p => p.trim());
                    if (priceRanges.length === 2) {
                        const minPrice = parseInt(priceRanges[0]) || 0;
                        const maxPrice = parseInt(priceRanges[1]) || Infinity;
                        const itemPrice = parseInt(item.getAttribute('data-price'));
                        
                        if (itemPrice < minPrice || itemPrice > maxPrice) {
                            shouldShow = false;
                        }
                    }
                }
                
                // Show/hide item
                if (shouldShow) {
                    item.style.display = 'block';
                    visibleItems++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Sort items
            sortMarketItems(sortBy);
            
            // Update UI
            updateMarketFilterResults(visibleItems, items.length);
            
            // Close modal
            closeMarketFilterModal();
        }
        
        function sortMarketItems(sortBy) {
            const container = document.getElementById('marketItemsContainer');
            const items = Array.from(container.querySelectorAll('.item-card'));
            
            items.sort((a, b) => {
                switch(sortBy) {
                    case 'price-low':
                        return parseInt(a.getAttribute('data-price')) - parseInt(b.getAttribute('data-price'));
                    case 'price-high':
                        return parseInt(b.getAttribute('data-price')) - parseInt(a.getAttribute('data-price'));
                    case 'name':
                        return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
                    case 'newest':
                    default:
                        return parseInt(b.getAttribute('data-created')) - parseInt(a.getAttribute('data-created'));
                }
            });
            
            // Re-append items in sorted order
            items.forEach(item => container.appendChild(item));
        }
        
        function updateMarketFilterResults(visibleCount, totalCount) {
            const sectionTitle = document.querySelector('#listed .section-title');
            
            if (visibleCount === 0) {
                sectionTitle.textContent = 'No Market Items Match Your Filters';
            } else if (visibleCount === totalCount) {
                sectionTitle.textContent = 'Market Items';
            } else {
                sectionTitle.textContent = `Market Items (${visibleCount} of ${totalCount})`;
            }
        }
        
        function resetMarketFilters() {
            document.getElementById('marketGame').value = 'all';
            document.getElementById('marketPriceRange').value = '';
            document.getElementById('marketSortBy').value = 'newest';
            
            applyMarketFilters();
        }

        // Filter functions for Auction Items
        function applyAuctionFilters() {
            const gameFilter = document.getElementById('auctionGame').value;
            const priceRange = document.getElementById('auctionPriceRange').value;
            const sortBy = document.getElementById('auctionSortBy').value;
            
            console.log('Applying auction filters:', { gameFilter, priceRange, sortBy });
            
            let items = Array.from(document.querySelectorAll('#auctionItemsContainer .item-card'));
            let visibleItems = 0;
            
            // Apply filters
            items.forEach(item => {
                let shouldShow = true;
                
                // Game filter
                if (gameFilter !== 'all') {
                    const itemAppId = item.getAttribute('data-appid');
                    if (itemAppId !== gameFilter) {
                        shouldShow = false;
                    }
                }
                
                // Price range filter
                if (priceRange.trim() !== '') {
                    const priceRanges = priceRange.split('-').map(p => p.trim());
                    if (priceRanges.length === 2) {
                        const minPrice = parseInt(priceRanges[0]) || 0;
                        const maxPrice = parseInt(priceRanges[1]) || Infinity;
                        const itemPrice = parseInt(item.getAttribute('data-price'));
                        
                        if (itemPrice < minPrice || itemPrice > maxPrice) {
                            shouldShow = false;
                        }
                    }
                }
                
                // Show/hide item
                if (shouldShow) {
                    item.style.display = 'block';
                    visibleItems++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Sort items
            sortAuctionItems(sortBy);
            
            // Update UI
            updateAuctionFilterResults(visibleItems, items.length);
            
            // Close modal
            closeAuctionFilterModal();
        }
        
        function sortAuctionItems(sortBy) {
            const container = document.getElementById('auctionItemsContainer');
            const items = Array.from(container.querySelectorAll('.item-card'));
            
            items.sort((a, b) => {
                switch(sortBy) {
                    case 'price-low':
                        return parseInt(a.getAttribute('data-price')) - parseInt(b.getAttribute('data-price'));
                    case 'price-high':
                        return parseInt(b.getAttribute('data-price')) - parseInt(a.getAttribute('data-price'));
                    case 'name':
                        return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
                    case 'newest':
                    default:
                        return parseInt(b.getAttribute('data-created')) - parseInt(a.getAttribute('data-created'));
                }
            });
            
            // Re-append items in sorted order
            items.forEach(item => container.appendChild(item));
        }
        
        function updateAuctionFilterResults(visibleCount, totalCount) {
            const sectionTitle = document.querySelector('#auction .section-title');
            
            if (visibleCount === 0) {
                sectionTitle.textContent = 'No Auction Items Match Your Filters';
            } else if (visibleCount === totalCount) {
                sectionTitle.textContent = 'Auction Items';
            } else {
                sectionTitle.textContent = `Auction Items (${visibleCount} of ${totalCount})`;
            }
        }
        
        function resetAuctionFilters() {
            document.getElementById('auctionGame').value = 'all';
            document.getElementById('auctionPriceRange').value = '';
            document.getElementById('auctionSortBy').value = 'newest';
            
            applyAuctionFilters();
        }

        // Helper functions
        function performSearch(query) {
            console.log(`Searching for: ${query}`);
            
            // Show some mock results for demonstration
            searchResults.innerHTML = `
                <div class="result-item">Searching for "${escapeHtml(query)}"...</div>
                <div class="result-item">"${escapeHtml(query)}" in Counter-Strike 2</div>
                <div class="result-item">"${escapeHtml(query)}" in DOTA 2</div>
            `;
            searchResults.style.display = 'block';
            
            // Filter items based on search
            filterItemsBySearch(query);
        }

        function filterItemsBySearch(query) {
            const activeSection = document.querySelector('.listing-section.active');
            const items = activeSection.querySelectorAll('.item-card');
            let hasMatches = false;
            
            items.forEach(item => {
                const itemName = item.querySelector('.item-name').textContent.toLowerCase();
                if (itemName.includes(query.toLowerCase())) {
                    item.style.display = 'block';
                    hasMatches = true;
                } else {
                    item.style.display = 'none';
                }
            });
        }

        function showAllItems() {
            const activeSection = document.querySelector('.listing-section.active');
            const items = activeSection.querySelectorAll('.item-card');
            items.forEach(item => {
                item.style.display = 'block';
            });
        }

        // List selection function
        function selectList(type) {
            // Remove active class from all buttons
            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Add active class to clicked button
            event.target.classList.add('active');

            // Hide all sections
            document.getElementById('listed').classList.remove('active');
            document.getElementById('auction').classList.remove('active');
            document.getElementById('recommended').classList.remove('active');

            // Show the selected section
            if (type === 'listed') {
                document.getElementById('listed').classList.add('active');
            } else if (type === 'auction') {
                document.getElementById('auction').classList.add('active');
            } else if (type === 'recommended') {
                document.getElementById('recommended').classList.add('active');
            }
        }

        // Image error handling function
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
                img.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjE1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMWExYTFhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg==';
            }
        }
    </script>
</body>
</html>