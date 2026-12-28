<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameStuff - Auction Statistics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            position: relative; /* allow absolute placement of the back link */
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

        /* Position the back link at the left while keeping title centered */
        .main-header .back-left {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 40px;
        }

        /* Stats Summary */
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 24px;
            display: flex;
            align-items: flex-start;
            gap: 18px;
            transition: var(--transition);
            overflow: hidden;
            position: relative;
            box-shadow: var(--shadow);
        }

        .stat-card::before {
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

        .stat-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .stat-icon.purchased {
            background: rgba(196, 43, 72, 0.1);
            color: var(--primary);
            border: 1px solid rgba(196, 43, 72, 0.3);
        }

        .stat-icon.sold {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        .stat-icon.average {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .stat-info {
            flex: 1;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--text);
            line-height: 1;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--text-light);
            font-weight: 500;
            margin-bottom: 6px;
        }

        .stat-amount {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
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
            margin-bottom: 20px;
        }

        .empty-action-btn {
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

        .empty-action-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        /* Statistics Page Specific Styles */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .overview-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .overview-card::before {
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

        .overview-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .overview-card:hover::before {
            opacity: 1;
        }

        .overview-card.net-worth {
            border-color: var(--warning);
        }

        .overview-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }

        .overview-icon.purchased {
            background: rgba(196, 43, 72, 0.1);
            color: var(--primary);
            border: 3px solid var(--primary);
        }

        .overview-icon.sold {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border: 3px solid var(--success);
        }

        .overview-icon.net {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
            border: 3px solid var(--warning);
        }

        .overview-content {
            flex: 1;
        }

        .overview-content h3 {
            color: var(--text);
            margin-bottom: 15px;
            font-size: 18px;
        }

        .overview-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .stat {
            text-align: center;
        }

        .stat .number {
            display: block;
            font-size: 24px;
            font-weight: bold;
            color: var(--text);
            margin-bottom: 5px;
        }

        .stat .number.positive {
            color: var(--success);
        }

        .stat .number.negative {
            color: var(--danger);
        }

        .stat .label {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
            height: fit-content;
            min-height: 400px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .chart-card::before {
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

        .chart-card:hover::before {
            opacity: 1;
        }

        .chart-card.full-width {
            grid-column: 1 / -1;
            min-height: 450px;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-header h3 {
            color: var(--text);
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-legend {
            display: flex;
            gap: 15px;
        }

        .legend-item {
            font-size: 12px;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .legend-item.purchased i {
            color: var(--primary);
        }

        .legend-item.sold i {
            color: var(--success);
        }

        .chart-container {
            position: relative;
            height: 300px;
            min-height: 300px;
        }

        /* Chart Empty State */
        .chart-empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            min-height: 300px;
            text-align: center;
            color: var(--text-muted);
            padding: 40px 20px;
        }

        .chart-empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
            color: var(--text-muted);
        }

        .chart-empty-state p {
            font-size: 14px;
            margin: 0;
            color: var(--text-muted);
        }

        /* Breakdown Section */
        .breakdown-section {
            margin-top: 40px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            box-shadow: var(--shadow);
        }

        .breakdown-section .section-title {
            margin-bottom: 0;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border);
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .breakdown-card {
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            transition: var(--transition);
        }

        .breakdown-card:hover {
            border-color: var(--primary);
        }

        .breakdown-card h4 {
            color: var(--text);
            margin-bottom: 15px;
            margin-top: 0;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
            font-size: 16px;
            font-weight: 600;
        }

        .breakdown-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .breakdown-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
        }

        .breakdown-item:last-child {
            border-bottom: none;
        }

        .game-name,
        .month-name {
            color: var(--text-light);
            font-size: 14px;
        }

        .game-count {
            color: var(--accent);
            font-weight: 600;
        }

        .month-stats {
            display: flex;
            gap: 10px;
        }

        .month-stats .purchased {
            color: var(--primary);
            font-size: 12px;
        }

        .month-stats .sold {
            color: var(--success);
            font-size: 12px;
        }

        /* Breakdown Empty State */
        .breakdown-empty-state {
            text-align: center;
            padding: 40px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
        }

        .breakdown-empty-state i {
            font-size: 36px;
            margin-bottom: 12px;
            opacity: 0.5;
            color: var(--text-muted);
        }

        .breakdown-empty-state p {
            font-size: 14px;
            margin: 0;
            color: var(--text-muted);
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
            .stats-overview,
            .stats-summary {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }

            .overview-stats {
                grid-template-columns: repeat(2, 1fr);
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

            .stats-summary,
            .stats-overview,
            .charts-grid {
                grid-template-columns: 1fr;
            }

            .chart-card.full-width {
                grid-column: 1;
            }

            .overview-stats {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .chart-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .chart-legend {
                justify-content: flex-start;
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

            .empty-state {
                padding: 60px 20px;
            }

            .empty-title {
                font-size: 1.4rem;
            }

            .stat-card,
            .overview-card {
                gap: 12px;
                padding: 16px;
            }

            .stat-value {
                font-size: 24px;
            }

            .stat-label {
                font-size: 12px;
            }

            .overview-stats {
                grid-template-columns: 1fr;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }

            .chart-card {
                min-height: 350px;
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
            <!-- Centered Title -->
            <div class="header-titles">
                <h1>Auction Statistics</h1>
            </div>

            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Analytics Dashboard</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            @if($transactions->isEmpty())
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h3 class="empty-title">No Statistics Available</h3>
                    <p class="empty-description">You don't have any completed transactions yet. Complete some auctions to see your statistics here!</p>
                    <a href="{{ route('user.auction-history') }}" class="empty-action-btn">
                        <i class="fas fa-history"></i> View History
                    </a>
                </div>
            @else
            <!-- Overview Stats -->
            <div class="stats-overview">
                <div class="overview-card">
                    <div class="overview-icon purchased">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="overview-content">
                        <h3>Purchased Items</h3>
                        <div class="overview-stats">
                            <div class="stat">
                                <span class="number">{{ $stats['purchased']['total'] }}</span>
                                <span class="label">Total Items</span>
                            </div>
                            <div class="stat">
                                <span class="number">{{ number_format($stats['purchased']['total_spent']) }}</span>
                                <span class="label">GSCoins Spent</span>
                            </div>
                            <div class="stat">
                                <span class="number">{{ number_format($stats['purchased']['avg_price']) }}</span>
                                <span class="label">Avg Price</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="overview-card">
                    <div class="overview-icon sold">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="overview-content">
                        <h3>Sold Items</h3>
                        <div class="overview-stats">
                            <div class="stat">
                                <span class="number">{{ $stats['sold']['total'] }}</span>
                                <span class="label">Total Items</span>
                            </div>
                            <div class="stat">
                                <span class="number">{{ number_format($stats['sold']['total_earned']) }}</span>
                                <span class="label">GSCoins Earned</span>
                            </div>
                            <div class="stat">
                                <span class="number">{{ number_format($stats['sold']['avg_price']) }}</span>
                                <span class="label">Avg Price</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="overview-card net-worth">
                    <div class="overview-icon net">
                        <i class="fas fa-balance-scale"></i>
                    </div>
                    <div class="overview-content">
                        <h3>Net Trading</h3>
                        <div class="overview-stats">
                            @php
                                $netAmount = $stats['sold']['total_earned'] - $stats['purchased']['total_spent'];
                                $netClass = $netAmount >= 0 ? 'positive' : 'negative';
                            @endphp
                            <div class="stat">
                                <span class="number {{ $netClass }}">{{ number_format(abs($netAmount)) }}</span>
                                <span class="label">GSCoins {{ $netAmount >= 0 ? 'Profit' : 'Loss' }}</span>
                            </div>
                            <div class="stat">
                                <span class="number">{{ $stats['purchased']['total'] + $stats['sold']['total'] }}</span>
                                <span class="label">Total Transactions</span>
                            </div>
                            <div class="stat">
                                <span class="number">{{ number_format($stats['sold']['total_earned'] / max($stats['purchased']['total_spent'], 1) * 100, 1) }}%</span>
                                <span class="label">ROI</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-grid">
                <!-- Monthly Activity Chart -->
                <div class="chart-card full-width">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-line"></i> Monthly Trading Activity</h3>
                        <div class="chart-legend">
                            <span class="legend-item purchased"><i class="fas fa-square"></i> Purchased</span>
                            <span class="legend-item sold"><i class="fas fa-square"></i> Sold</span>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="monthlyActivityChart"></canvas>
                    </div>
                </div>

                <!-- Game Distribution -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-gamepad"></i> Purchases by Game</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="purchaseGameChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-gamepad"></i> Sales by Game</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="saleGameChart"></canvas>
                    </div>
                </div>

                <!-- Price Distribution -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-money-bill-wave"></i> Purchase Price Ranges</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="purchasePriceChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-money-bill-wave"></i> Sale Price Ranges</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="salePriceChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-calendar-alt"></i> Trading Timeline</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="timelineChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Detailed Breakdown -->
            <div class="breakdown-section">
                <h2 class="section-title">
                    <i class="fas fa-chart-pie"></i> Detailed Breakdown
                </h2>
                                
                <div class="breakdown-card">
                    <h4>Top Purchased Games</h4>
                    @if($stats['purchased']['game_distribution']->isEmpty())
                        <div class="breakdown-empty-state">
                            <i class="fas fa-shopping-cart"></i>
                            <p>No purchased games data available</p>
                        </div>
                    @else
                    <div class="breakdown-list">
                        @foreach($stats['purchased']['game_distribution']->take(5) as $appid => $count)
                            <div class="breakdown-item">
                                <span class="game-name">
                                    @php
                                        $gameName = match((int) $appid) {
                                            730 => 'Counter-Strike 2',
                                            570 => 'Dota 2',
                                            default => 'Unknown Game',
                                        };
                                    @endphp
                                    {{ $gameName }}
                                </span>
                                <span class="game-count">{{ $count }} items</span>
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                <div class="breakdown-card">
                    <h4>Top Sold Games</h4>
                    @if($stats['sold']['game_distribution']->isEmpty())
                        <div class="breakdown-empty-state">
                            <i class="fas fa-coins"></i>
                            <p>No sold games data available</p>
                        </div>
                    @else
                    <div class="breakdown-list">
                        @foreach($stats['sold']['game_distribution']->take(5) as $appid => $count)
                            <div class="breakdown-item">
                                <span class="game-name">
                                    @php
                                        $gameName = match((int) $appid) {
                                            730 => 'Counter-Strike 2',
                                            570 => 'Dota 2',
                                            default => 'Unknown Game',
                                        };
                                    @endphp
                                    {{ $gameName }}
                                </span>
                                <span class="game-count">{{ $count }} items</span>
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                <div class="breakdown-card">
                    <h4>Monthly Performance</h4>
                    @php
                        $monthlyPurchasedArray = $stats['purchased']['monthly_data']->toArray();
                        $monthlySoldArray = $stats['sold']['monthly_data']->toArray();
                        $monthlySliced = array_slice($monthlyPurchasedArray, 0, 6);
                    @endphp
                    @if((empty($monthlyPurchasedArray) && empty($monthlySoldArray)) || empty($monthlySliced))
                        <div class="breakdown-empty-state">
                            <i class="fas fa-calendar-alt"></i>
                            <p>No monthly performance data available</p>
                        </div>
                    @else
                    <div class="breakdown-list">
                        @foreach($monthlySliced as $month => $data)
                        <div class="breakdown-item">
                            <span class="month-name">{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('M Y') }}</span>
                            <span class="month-stats">
                                <span class="purchased">B: {{ $data['count'] ?? 0 }}</span>
                                <span class="sold">S: {{ $stats['sold']['monthly_data'][$month]['count'] ?? 0 }}</span>
                            </span>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </main>
    </div>

    @if(!$transactions->isEmpty())
    <script>
        // Prepare chart data from PHP
        const monthlyData = @json($stats['purchased']['monthly_data']);
        const monthlySoldData = @json($stats['sold']['monthly_data']);
        const purchasePriceData = @json($stats['purchased']['price_ranges']);
        const salePriceData = @json($stats['sold']['price_ranges']);

        // Game Distribution Charts - Fixed
        const purchaseGameData = @json($stats['purchased']['game_distribution']);
        const saleGameData = @json($stats['sold']['game_distribution']);

        // Get all unique game IDs from both datasets
        const allGameIds = [...new Set([
            ...Object.keys(purchaseGameData),
            ...Object.keys(saleGameData)
        ])];

        // Map game IDs to game names
        const gameIdToName = {
            '730': 'Counter-Strike 2',
            '570': 'Dota 2',
            'unknown': 'Unknown Game'
        };

        // Prepare data for charts
        const gameLabels = allGameIds.map(gameId => gameIdToName[gameId] || `Game ${gameId}`);
        const purchaseGameCounts = allGameIds.map(gameId => purchaseGameData[gameId] || 0);
        const saleGameCounts = allGameIds.map(gameId => saleGameData[gameId] || 0);

        // Monthly Activity Chart
        const monthlyLabels = Object.keys(monthlyData).map(month => {
            const date = new Date(month + '-01');
            return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
        });

        const monthlyPurchaseData = Object.values(monthlyData).map(data => data.count || 0);
        const monthlySoldCountData = Object.values(monthlySoldData).map(data => data.count || 0);
        const monthlyPurchaseAmount = Object.values(monthlyData).map(data => data.total || 0);
        const monthlySoldAmount = Object.values(monthlySoldData).map(data => data.total || 0);

        // Helper function to show empty state
        function showChartEmptyState(chartId, icon, message) {
            const chartContainer = document.getElementById(chartId).parentElement;
            chartContainer.innerHTML = `
                <div class="chart-empty-state">
                    <i class="${icon}"></i>
                    <p>${message}</p>
                </div>
            `;
        }

        // Monthly Activity Chart - Check if there's any data
        const hasMonthlyData = Object.keys(monthlyData).length > 0 || Object.keys(monthlySoldData).length > 0;
        if (!hasMonthlyData || (monthlyPurchaseData.every(v => v === 0) && monthlySoldCountData.every(v => v === 0))) {
            showChartEmptyState('monthlyActivityChart', 'fas fa-chart-line', 'No monthly activity data available');
        } else {
        new Chart(document.getElementById('monthlyActivityChart'), {
            type: 'bar',
            data: {
                labels: monthlyLabels,
                datasets: [
                    {
                        label: 'Items Purchased',
                        data: monthlyPurchaseData,
                        backgroundColor: 'rgba(196, 43, 72, 0.8)',
                        borderColor: 'rgba(196, 43, 72, 1)',
                        borderWidth: 2,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Items Sold',
                        data: monthlySoldCountData,
                        backgroundColor: 'rgba(40, 167, 69, 0.8)',
                        borderColor: 'rgba(40, 167, 69, 1)',
                        borderWidth: 2,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Amount Spent (GSCoins)',
                        data: monthlyPurchaseAmount,
                        backgroundColor: 'rgba(196, 43, 72, 0.3)',
                        borderColor: 'rgba(196, 43, 72, 0.8)',
                        borderWidth: 1,
                        type: 'line',
                        yAxisID: 'y1'
                    },
                    {
                        label: 'Amount Earned (GSCoins)',
                        data: monthlySoldAmount,
                        backgroundColor: 'rgba(40, 167, 69, 0.3)',
                        borderColor: 'rgba(40, 167, 69, 0.8)',
                        borderWidth: 1,
                        type: 'line',
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Number of Items'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'GSCoins Amount'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });
        }

        // Game Distribution Charts - Updated with new logic
        // Only create charts if we have data
        if (purchaseGameCounts.some(count => count > 0)) {
            new Chart(document.getElementById('purchaseGameChart'), {
                type: 'doughnut',
                data: {
                    labels: gameLabels,
                    datasets: [{
                        data: purchaseGameCounts,
                        backgroundColor: [
                            'rgba(196, 43, 72, 0.8)',
                            'rgba(92, 68, 169, 0.8)',
                            'rgba(255, 193, 7, 0.8)',
                            'rgba(40, 167, 69, 0.8)',
                            'rgba(33, 37, 41, 0.8)'
                        ],
                        borderColor: [
                            'rgba(196, 43, 72, 1)',
                            'rgba(92, 68, 169, 1)',
                            'rgba(255, 193, 7, 1)',
                            'rgba(40, 167, 69, 1)',
                            'rgba(33, 37, 41, 1)'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        } else {
            showChartEmptyState('purchaseGameChart', 'fas fa-gamepad', 'No purchase data available');
        }

        if (saleGameCounts.some(count => count > 0)) {
            new Chart(document.getElementById('saleGameChart'), {
                type: 'doughnut',
                data: {
                    labels: gameLabels,
                    datasets: [{
                        data: saleGameCounts,
                        backgroundColor: [
                            'rgba(196, 43, 72, 0.8)',
                            'rgba(92, 68, 169, 0.8)',
                            'rgba(255, 193, 7, 0.8)',
                            'rgba(40, 167, 69, 0.8)',
                            'rgba(33, 37, 41, 0.8)'
                        ],
                        borderColor: [
                            'rgba(196, 43, 72, 1)',
                            'rgba(92, 68, 169, 1)',
                            'rgba(255, 193, 7, 1)',
                            'rgba(40, 167, 69, 1)',
                            'rgba(33, 37, 41, 1)'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        } else {
            showChartEmptyState('saleGameChart', 'fas fa-gamepad', 'No sales data available');
        }

        // Price Range Charts
        const priceLabels = Object.keys(purchasePriceData);
        const purchasePriceCounts = Object.values(purchasePriceData);
        const salePriceCounts = Object.values(salePriceData);

        // Purchase Price Chart - Check if there's any data
        if (priceLabels.length === 0 || purchasePriceCounts.every(v => v === 0)) {
            showChartEmptyState('purchasePriceChart', 'fas fa-money-bill-wave', 'No purchase price data available');
        } else {
        new Chart(document.getElementById('purchasePriceChart'), {
            type: 'bar',
            data: {
                labels: priceLabels,
                datasets: [{
                    label: 'Items Purchased',
                    data: purchasePriceCounts,
                    backgroundColor: 'rgba(196, 43, 72, 0.8)',
                    borderColor: 'rgba(196, 43, 72, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Items'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Price Range (GSCoins)'
                        }
                    }
                }
            }
        });
        }

        // Sale Price Chart - Check if there's any data
        if (priceLabels.length === 0 || salePriceCounts.every(v => v === 0)) {
            showChartEmptyState('salePriceChart', 'fas fa-money-bill-wave', 'No sale price data available');
        } else {
        new Chart(document.getElementById('salePriceChart'), {
            type: 'bar',
            data: {
                labels: priceLabels,
                datasets: [{
                    label: 'Items Sold',
                    data: salePriceCounts,
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Items'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Price Range (GSCoins)'
                        }
                    }
                }
            }
        });
        }

        // Timeline Chart
        const allMonths = [...new Set([...Object.keys(monthlyData), ...Object.keys(monthlySoldData)])].sort();
        const timelineLabels = allMonths.map(month => {
            const date = new Date(month + '-01');
            return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
        });

        const cumulativePurchases = [];
        const cumulativeSales = [];
        let purchaseSum = 0;
        let saleSum = 0;

        allMonths.forEach(month => {
            purchaseSum += monthlyData[month]?.count || 0;
            saleSum += monthlySoldData[month]?.count || 0;
            cumulativePurchases.push(purchaseSum);
            cumulativeSales.push(saleSum);
        });

        // Timeline Chart - Check if there's any data
        if (allMonths.length === 0 || (cumulativePurchases.every(v => v === 0) && cumulativeSales.every(v => v === 0))) {
            showChartEmptyState('timelineChart', 'fas fa-calendar-alt', 'No timeline data available');
        } else {
        new Chart(document.getElementById('timelineChart'), {
            type: 'line',
            data: {
                labels: timelineLabels,
                datasets: [
                    {
                        label: 'Cumulative Purchases',
                        data: cumulativePurchases,
                        borderColor: 'rgba(196, 43, 72, 1)',
                        backgroundColor: 'rgba(196, 43, 72, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Cumulative Sales',
                        data: cumulativeSales,
                        borderColor: 'rgba(40, 167, 69, 1)',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Cumulative Items'
                        }
                    }
                }
            }
        });
        }
    </script>
    @endif
</body>
</html>