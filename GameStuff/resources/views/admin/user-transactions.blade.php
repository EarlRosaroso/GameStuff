<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GameStuff - User Transactions</title>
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
            margin-bottom: 30px;
            padding: 25px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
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
            padding: 10px 18px;
            background: var(--accent);
            color: white;
            border-radius: var(--radius);
            font-size: 0.9rem;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            font-weight: 500;
        }

        .back-btn:hover {
            background: var(--card-bg-light);
            transform: translateY(-2px);
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .stats-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--accent);
            border: none;
            border-radius: var(--radius);
            color: white;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .stats-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        /* Stats Panel */
        .stats-panel {
            display: none;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            min-width: 160px;
            flex: 1;
        }

        .stat-card::before {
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

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
            border-color: var(--primary);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* Toggle Section */
        .toggle-section {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            align-items: center;
        }

        .toggle-btn {
            display: inline-flex;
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
        }

        .toggle-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
        }

        .toggle-btn.active {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        /* History Sections */
        .history-section {
            display: none;
            margin-top: 20px;
        }

        .history-section.active {
            display: block;
        }

        /* Table Container */
        .table-container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }

        .table-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-count {
            background: var(--accent);
            color: white;
            padding: 8px 16px;
            border-radius: var(--radius);
            font-size: 0.9rem;
            font-weight: 600;
        }

        /* Table Styles */
        .history-table-container {
            overflow-x: auto;
            border-radius: var(--radius-sm);
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            overflow: hidden;
            min-width: 1000px;
        }

        .history-table th {
            background: var(--accent);
            color: white;
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--accent-dark);
            font-size: 0.9rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .history-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            font-size: 0.85rem;
        }

        .history-table tr {
            transition: var(--transition);
        }

        .history-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
        }

        .history-table tr:last-child td {
            border-bottom: none;
        }

        /* Game Badge */
        .game-badge {
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-light);
        }

        /* Status Badges */
        .status {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .status-completed {
            background: var(--success);
            color: white;
        }

        .status-pending {
            background: var(--warning);
            color: #212529;
        }

        .status-cancelled, .status-failed {
            background: var(--danger);
            color: white;
        }

        /* Link Styles */
        .user-link {
            color: var(--primary);
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
        }

        .user-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Empty State */
        .empty-text {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
            font-size: 1rem;
        }

        /* Mobile Card View for Table */
        .mobile-cards {
            display: none;
            flex-direction: column;
            gap: 16px;
            padding: 20px;
        }

        .mobile-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .mobile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0;
            transition: var(--transition);
        }

        .mobile-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .mobile-card:hover::before {
            opacity: 1;
        }

        .mobile-card-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }

        .mobile-card-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .mobile-card-label {
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .mobile-card-value {
            color: var(--text-light);
            font-size: 14px;
            font-weight: 500;
            text-align: right;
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
            .history-table {
                font-size: 0.8rem;
            }
            
            .history-table th,
            .history-table td {
                padding: 10px 8px;
            }
            
            .stats-panel {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .welcome-message {
                font-size: 1.5rem;
            }
            
            .toggle-section {
                flex-direction: column;
                align-items: stretch;
            }
            
            .toggle-btn {
                width: 100%;
                justify-content: center;
            }
            
            .table-container {
                padding: 15px;
            }
            
            .section-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
        }

        @media (max-width: 640px) {
            /* Hide table on mobile, show cards instead */
            .history-table {
                display: none;
            }
            
            .mobile-cards {
                display: flex;
            }
            
            .table-container {
                overflow: visible;
                max-height: none;
            }
            
            .section-title {
                font-size: 1.4rem;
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
            
            .stat-card {
                min-width: 100%;
            }
            
            .mobile-card {
                padding: 16px;
            }
            
            .mobile-card-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
            
            .mobile-card-value {
                text-align: left;
            }
        }

        /* Scrollbar Styling */
        .history-table-container::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .history-table-container::-webkit-scrollbar-track {
            background: var(--card-bg);
            border-radius: 3px;
        }

        .history-table-container::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 3px;
        }

        .history-table-container::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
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
                    <i class="fas fa-exchange-alt"></i> User Transactions
                </h1>
                <div class="admin-badge">
                    <i class="fas fa-shield-alt"></i>
                    Administrator
                </div>
            </div>

            <div class="header-actions">
                <a href="{{ route('admin.dashboard') }}" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button id="view-stats-btn" class="stats-btn">
                    <i class="fas fa-chart-bar"></i> View Statistics
                </button>
            </div>
        </div>

        @php
            $games = [730=>'Counter-Strike 2',570=>'Dota 2'];

            // Market stats
            $marketCount = $marketTransactions->count();
            $marketRevenue = $marketTransactions->sum('price');
            $marketAvg = $marketTransactions->count() ? $marketTransactions->avg('price') : 0;
            $marketHighest = $marketTransactions->count() ? $marketTransactions->max('price') : 0;

            $marketTopSeller = $marketTransactions->count() ? 
                $marketTransactions->filter(fn($t)=>$t->seller)
                    ->groupBy(fn($t)=>$t->seller->username)
                    ->map(fn($g)=>$g->sum('price'))
                    ->sortDesc()
                    ->keys()
                    ->first()
                : 'N/A';

            // Top purchased game
            $marketTopPurchasedGame = $marketTransactions->filter(fn($t)=>$t->item)
                ->groupBy(fn($t)=>$t->item->appid)
                ->map(fn($g)=>$g->count())
                ->sortDesc()
                ->keys()
                ->first();
            $marketTopPurchasedGameName = $games[$marketTopPurchasedGame] ?? 'N/A';

            // Top sold game
            $marketTopSoldGame = $marketTransactions->filter(fn($t)=>$t->item)
                ->groupBy(fn($t)=>$t->item->appid)
                ->map(fn($g)=>$g->count())
                ->sortDesc()
                ->keys()
                ->first();
            $marketTopSoldGameName = $games[$marketTopSoldGame] ?? 'N/A';

            // Auction stats
            $auctionCount = $auctionTransactions->count();
            $auctionRevenue = $auctionTransactions->sum('price');
            $auctionAvg = $auctionTransactions->count() ? $auctionTransactions->avg('price') : 0;
            $auctionHighest = $auctionTransactions->count() ? $auctionTransactions->max('price') : 0;

            $auctionTopSeller = $auctionTransactions->count() ? 
                $auctionTransactions->filter(fn($t)=>$t->seller)
                    ->groupBy(fn($t)=>$t->seller->username)
                    ->map(fn($g)=>$g->sum('price'))
                    ->sortDesc()
                    ->keys()
                    ->first()
                : 'N/A';

            // Auction top purchased/sold games
            $auctionTopPurchasedGame = $auctionTransactions->filter(fn($t)=>$t->auctionItem)
                ->groupBy(fn($t)=>$t->auctionItem->appid)
                ->map(fn($g)=>$g->count())
                ->sortDesc()
                ->keys()
                ->first();
            $auctionTopPurchasedGameName = $games[$auctionTopPurchasedGame] ?? 'N/A';

            $auctionTopSoldGame = $auctionTransactions->filter(fn($t)=>$t->auctionItem)
                ->groupBy(fn($t)=>$t->auctionItem->appid)
                ->map(fn($g)=>$g->count())
                ->sortDesc()
                ->keys()
                ->first();
            $auctionTopSoldGameName = $games[$auctionTopSoldGame] ?? 'N/A';
        @endphp

        <!-- Toggle Section -->
        <div class="toggle-section">
            <button id="btn-market" class="toggle-btn active" onclick="showSection('market')">
                <i class="fas fa-store"></i> Market Transactions
            </button>
            <button id="btn-auction" class="toggle-btn" onclick="showSection('auction')">
                <i class="fas fa-gavel"></i> Auction Transactions
            </button>
        </div>

        <!-- MARKET SECTION -->
        <div id="market-section" class="history-section active">
            <!-- Market Stats -->
            <div id="market-stats" class="stats-panel">
                <div class="stat-card">
                    <div class="stat-value">{{ $marketCount }}</div>
                    <div class="stat-label">Total Records</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ number_format($marketRevenue) }}</div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ number_format($marketAvg) }}</div>
                    <div class="stat-label">Average Price</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ number_format($marketHighest) }}</div>
                    <div class="stat-label">Highest Sale</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ $marketTopSeller }}</div>
                    <div class="stat-label">Top Seller</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ $marketTopPurchasedGameName }}</div>
                    <div class="stat-label">Top Purchased Game</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ $marketTopSoldGameName }}</div>
                    <div class="stat-label">Top Sold Game</div>
                </div>
            </div>

            <!-- Market Table -->
            <div class="table-container">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-store"></i> Market Transactions
                    </h2>
                    <span class="section-count">{{ $marketCount }} records</span>
                </div>

                @if($marketTransactions->isEmpty())
                    <p class="empty-text">No market transactions found.</p>
                @else
                    <div class="history-table-container">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Item</th>
                                    <th>Game</th>
                                    <th>Buyer</th>
                                    <th>Seller</th>
                                    <th>Price</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($marketTransactions as $tx)
                                    @php
                                        $item = $tx->item;
                                        $appid = $item->appid ?? null;
                                        $gameLabel = $appid==730?'CS2':($appid==570?'Dota 2':'Unknown');
                                    @endphp
                                    <tr class="history-row">
                                        <td><strong>#{{ $tx->id }}</strong></td>
                                        <td>{{ $item->name ?? 'Item deleted' }}</td>
                                        <td><span class="game-badge">{{ $gameLabel }}</span></td>
                                        <td>
                                            @if($tx->buyer)
                                                <a href="{{ route('profile.public', $tx->buyer->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i> {{ $tx->buyer->username }}
                                                </a>
                                            @else
                                                Unknown
                                            @endif
                                        </td>
                                        <td>
                                            @if($tx->seller)
                                                <a href="{{ route('profile.public', $tx->seller->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i> {{ $tx->seller->username }}
                                                </a>
                                            @else
                                                Unknown
                                            @endif
                                        </td>
                                        <td><i class="fas fa-coins"></i> {{ number_format($tx->price) }}</td>
                                        <td>{{ $tx->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                                        <td>
                                            <span class="status status-{{ strtolower($tx->status) }}">
                                                <i class="fas {{ $tx->status==='completed'?'fa-check':($tx->status==='pending'?'fa-clock':'fa-times') }}"></i>
                                                {{ ucfirst($tx->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        
                        <!-- Mobile Card View -->
                        <div class="mobile-cards">
                            @foreach($marketTransactions as $tx)
                                @php
                                    $item = $tx->item;
                                    $appid = $item->appid ?? null;
                                    $gameLabel = $appid==730?'CS2':($appid==570?'Dota 2':'Unknown');
                                @endphp
                                <div class="mobile-card">
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">ID</span>
                                        <span class="mobile-card-value"><strong>#{{ $tx->id }}</strong></span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Item</span>
                                        <span class="mobile-card-value">{{ $item->name ?? 'Item deleted' }}</span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Game</span>
                                        <span class="mobile-card-value"><span class="game-badge">{{ $gameLabel }}</span></span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Buyer</span>
                                        <span class="mobile-card-value">
                                            @if($tx->buyer)
                                                <a href="{{ route('profile.public', $tx->buyer->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i> {{ $tx->buyer->username }}
                                                </a>
                                            @else
                                                Unknown
                                            @endif
                                        </span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Seller</span>
                                        <span class="mobile-card-value">
                                            @if($tx->seller)
                                                <a href="{{ route('profile.public', $tx->seller->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i> {{ $tx->seller->username }}
                                                </a>
                                            @else
                                                Unknown
                                            @endif
                                        </span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Price</span>
                                        <span class="mobile-card-value"><i class="fas fa-coins"></i> {{ number_format($tx->price) }}</span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Date</span>
                                        <span class="mobile-card-value">{{ $tx->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Status</span>
                                        <span class="mobile-card-value">
                                            <span class="status status-{{ strtolower($tx->status) }}">
                                                <i class="fas {{ $tx->status==='completed'?'fa-check':($tx->status==='pending'?'fa-clock':'fa-times') }}"></i>
                                                {{ ucfirst($tx->status) }}
                                            </span>
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- AUCTION SECTION -->
        <div id="auction-section" class="history-section">
            <!-- Auction Stats -->
            <div id="auction-stats" class="stats-panel">
                <div class="stat-card">
                    <div class="stat-value">{{ $auctionCount }}</div>
                    <div class="stat-label">Total Records</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ number_format($auctionRevenue) }}</div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ number_format($auctionAvg) }}</div>
                    <div class="stat-label">Average Price</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ number_format($auctionHighest) }}</div>
                    <div class="stat-label">Highest Sale</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ $auctionTopSeller }}</div>
                    <div class="stat-label">Top Seller</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ $auctionTopPurchasedGameName }}</div>
                    <div class="stat-label">Top Purchased Game</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">{{ $auctionTopSoldGameName }}</div>
                    <div class="stat-label">Top Sold Game</div>
                </div>
            </div>

            <!-- Auction Table -->
            <div class="table-container">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-gavel"></i> Auction Transactions
                    </h2>
                    <span class="section-count">{{ $auctionCount }} records</span>
                </div>

                @if($auctionTransactions->isEmpty())
                    <p class="empty-text">No auction transactions found.</p>
                @else
                    <div class="history-table-container">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Item</th>
                                    <th>Game</th>
                                    <th>Buyer</th>
                                    <th>Seller</th>
                                    <th>Price</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($auctionTransactions as $tx)
                                    @php
                                        $item = $tx->auctionItem;
                                        $appid = $item?->appid ?? null;
                                        $gameLabel = $appid==730?'CS2':($appid==570?'Dota 2':'Unknown');
                                    @endphp
                                    <tr class="history-row">
                                        <td><strong>#{{ $tx->id }}</strong></td>
                                        <td>{{ $item->name ?? 'Item deleted' }}</td>
                                        <td><span class="game-badge">{{ $gameLabel }}</span></td>
                                        <td>
                                            @if($tx->buyer)
                                                <a href="{{ route('profile.public', $tx->buyer->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i> {{ $tx->buyer->username }}
                                                </a>
                                            @else
                                                Unknown
                                            @endif
                                        </td>
                                        <td>
                                            @if($tx->seller)
                                                <a href="{{ route('profile.public', $tx->seller->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i> {{ $tx->seller->username }}
                                                </a>
                                            @else
                                                Unknown
                                            @endif
                                        </td>
                                        <td><i class="fas fa-coins"></i> {{ number_format($tx->price) }}</td>
                                        <td>{{ $tx->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</td>
                                        <td>
                                            <span class="status status-{{ strtolower($tx->status) }}">
                                                <i class="fas {{ $tx->status==='completed'?'fa-check':($tx->status==='pending'?'fa-clock':'fa-times') }}"></i>
                                                {{ ucfirst($tx->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        
                        <!-- Mobile Card View -->
                        <div class="mobile-cards">
                            @foreach($auctionTransactions as $tx)
                                @php
                                    $item = $tx->auctionItem;
                                    $appid = $item?->appid ?? null;
                                    $gameLabel = $appid==730?'CS2':($appid==570?'Dota 2':'Unknown');
                                @endphp
                                <div class="mobile-card">
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">ID</span>
                                        <span class="mobile-card-value"><strong>#{{ $tx->id }}</strong></span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Item</span>
                                        <span class="mobile-card-value">{{ $item->name ?? 'Item deleted' }}</span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Game</span>
                                        <span class="mobile-card-value"><span class="game-badge">{{ $gameLabel }}</span></span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Buyer</span>
                                        <span class="mobile-card-value">
                                            @if($tx->buyer)
                                                <a href="{{ route('profile.public', $tx->buyer->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i> {{ $tx->buyer->username }}
                                                </a>
                                            @else
                                                Unknown
                                            @endif
                                        </span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Seller</span>
                                        <span class="mobile-card-value">
                                            @if($tx->seller)
                                                <a href="{{ route('profile.public', $tx->seller->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i> {{ $tx->seller->username }}
                                                </a>
                                            @else
                                                Unknown
                                            @endif
                                        </span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Price</span>
                                        <span class="mobile-card-value"><i class="fas fa-coins"></i> {{ number_format($tx->price) }}</span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Date</span>
                                        <span class="mobile-card-value">{{ $tx->created_at?->format('M j, Y g:i A') ?? 'Unknown' }}</span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Status</span>
                                        <span class="mobile-card-value">
                                            <span class="status status-{{ strtolower($tx->status) }}">
                                                <i class="fas {{ $tx->status==='completed'?'fa-check':($tx->status==='pending'?'fa-clock':'fa-times') }}"></i>
                                                {{ ucfirst($tx->status) }}
                                            </span>
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

<script>
function showSection(type) {
    document.querySelectorAll('.history-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.toggle-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(type + '-section').classList.add('active');
    document.getElementById('btn-' + type).classList.add('active');
    hideAllStats();
}

function hideAllStats() {
    ['market', 'auction'].forEach(t => {
        let panel = document.getElementById(t + '-stats');
        if (panel) panel.style.display = 'none';
    });
}

document.getElementById('view-stats-btn').addEventListener('click', function() {
    const marketActive = document.getElementById('market-section').classList.contains('active');
    const auctionActive = document.getElementById('auction-section').classList.contains('active');
    
    if (marketActive) {
        const marketStats = document.getElementById('market-stats');
        marketStats.style.display = marketStats.style.display === 'flex' ? 'none' : 'flex';
    } else if (auctionActive) {
        const auctionStats = document.getElementById('auction-stats');
        auctionStats.style.display = auctionStats.style.display === 'flex' ? 'none' : 'flex';
    }
});

document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to table rows
    document.querySelectorAll('.history-row').forEach(row => {
        row.addEventListener('mouseenter', () => {
            row.style.transform = 'translateX(5px)';
            row.style.transition = 'transform 120ms ease';
        });
        row.addEventListener('mouseleave', () => {
            row.style.transform = 'translateX(0)';
        });
    });

    // Add click animation for mobile cards
    const mobileCards = document.querySelectorAll('.mobile-card');
    mobileCards.forEach(card => {
        card.addEventListener('click', function() {
            this.style.transform = 'translateY(-3px)';
            setTimeout(() => {
                this.style.transform = '';
            }, 150);
        });
    });
});
</script>
</body>
</html>