<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameStuff - Top-Up History</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            /* Gaming Marketplace Color Palette - EXACT FROM MARKET HISTORY */
            --primary: #c42b48;
            --primary-dark: #a82439;
            --primary-light: rgba(196, 43, 72, 0.1);
            --accent: #5c44a9;
            --accent-dark: #4a3690;
            --accent-light: rgba(92, 68, 169, 0.1);
            --danger: #d9534f;
            --warning: #ffc107;
            --success: #28a745;
            
            /* Dark Theme Colors - EXACT FROM MARKET HISTORY */
            --dark-bg: #19171b;
            --dark-bg-light: #211e24;
            --card-bg: #2a2730;
            --card-bg-light: #332e3c;
            --border: #3d3845;
            
            /* Text Colors - EXACT FROM MARKET HISTORY */
            --text: #ffffff;
            --text-light: #e8e8eb;
            --text-muted: #a8a8b3;
            
            /* Design System - EXACT FROM MARKET HISTORY */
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

        /* Animated background elements - EXACT FROM MARKET HISTORY */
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

        /* Container - EXACT FROM MARKET HISTORY */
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

        /* Header Section - EXACT FROM MARKET HISTORY */
        .main-header {
            margin-bottom: 30px;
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
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin: 5px 0;
        }

        /* Main Content - EXACT FROM MARKET HISTORY */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 40px;
        }

        /* Stats Summary - EXACT FROM MARKET HISTORY */
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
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

        .stat-icon.total {
            background: rgba(196, 43, 72, 0.1);
            color: var(--primary);
            border: 1px solid rgba(196, 43, 72, 0.3);
        }

        .stat-icon.coins {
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

        /* History Sections - EXACT FROM MARKET HISTORY */
        .history-section {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .history-section.active {
            display: block;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border);
        }

        .section-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .section-count {
            background: var(--card-bg-light);
            color: var(--text-muted);
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 13px;
            font-weight: 500;
        }

        /* Table Styling - Mobile Responsive - EXACT FROM MARKET HISTORY */
        .table-container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: auto;
            max-height: 700px;
            scrollbar-width: thin;
            scrollbar-color: var(--border) var(--dark-bg);
            box-shadow: var(--shadow);
        }

        .table-container::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .table-container::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        .table-container::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 4px;
        }

        .table-container::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            min-width: 800px;
        }

        .history-table th,
        .history-table td {
            padding: 16px 14px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
            word-wrap: break-word;
        }

        .history-table thead {
            position: sticky;
            top: 0;
            z-index: 10;
            background: var(--card-bg);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        .history-table th {
            color: var(--text-muted);
            font-weight: 600;
            font-size: 12px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            text-align: left;
        }

        /* Table Column Widths - ADJUSTED FOR TOP-UP DATA */
        .history-table th:nth-child(1),
        .history-table td:nth-child(1) {
            width: 10%;
        }

        .history-table th:nth-child(2),
        .history-table td:nth-child(2) {
            width: 15%;
        }

        .history-table th:nth-child(3),
        .history-table td:nth-child(3) {
            width: 15%;
        }

        .history-table th:nth-child(4),
        .history-table td:nth-child(4) {
            width: 20%;
        }

        .history-table th:nth-child(5),
        .history-table td:nth-child(5) {
            width: 15%;
        }

        .history-table th:nth-child(6),
        .history-table td:nth-child(6) {
            width: 25%;
        }

        .history-row {
            transition: var(--transition);
        }

        .history-row:hover {
            background: var(--card-bg-light);
        }

        .history-row:last-child td {
            border-bottom: none;
        }

        /* Cell Styling - UPDATED WITH CORRECT COLORS */
        .id-cell {
            font-weight: 600;
            color: var(--accent);
        }

        .amount-cell {
            text-align: left;
        }

        .amount-value {
            font-weight: 600;
            color: var(--accent);
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }

        .amount-label {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .coins-cell {
            text-align: left;
        }

        .coins-value {
            font-weight: 600;
            color: var(--warning);
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }

        .coins-label {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .payment-cell {
            text-align: left;
        }

        .payment-badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            justify-content: center;
            border: 1px solid;
            text-transform: capitalize;
        }

        .payment-gcash {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border-color: rgba(40, 167, 69, 0.3);
        }

        .payment-paypal {
            background: rgba(92, 68, 169, 0.1);
            color: var(--accent);
            border-color: rgba(92, 68, 169, 0.3);
        }

        .payment-card {
            background: rgba(108, 117, 125, 0.1);
            color: var(--text-muted);
            border-color: rgba(108, 117, 125, 0.3);
        }

        .date-cell {
            text-align: left;
        }

        .date-value {
            font-weight: 500;
            color: var(--text);
            font-size: 14px;
        }

        .time-value {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 3px;
        }

        /* Status Badge - EXACT FROM MARKET HISTORY */
        .status {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            justify-content: center;
            border: 1px solid;
        }

        .status-completed {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border-color: rgba(40, 167, 69, 0.3);
        }

        .status-pending {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
            border-color: rgba(255, 193, 7, 0.3);
        }

        .status-failed {
            background: rgba(217, 83, 79, 0.1);
            color: var(--danger);
            border-color: rgba(217, 83, 79, 0.3);
        }

        /* Empty States - EXACT FROM MARKET HISTORY */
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

        /* Mobile Card View for Table - EXACT FROM MARKET HISTORY */
        .mobile-cards {
            display: none;
            flex-direction: column;
            gap: 16px;
        }

        .mobile-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .mobile-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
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

        /* Utility Classes */
        .hidden {
            display: none !important;
        }

        /* Custom font for Torus - EXACT FROM MARKET HISTORY */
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

        /* Responsive Design - EXACT FROM MARKET HISTORY */
        @media (max-width: 1024px) {
            .stats-summary {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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

            .stats-summary {
                grid-template-columns: 1fr;
            }

            .table-container {
                max-height: 500px;
                border-radius: var(--radius);
            }

            .history-table th,
            .history-table td {
                padding: 12px 10px;
                font-size: 13px;
            }

            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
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
            
            .section-header {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }
            
            .section-count {
                align-self: flex-start;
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

            .stat-card {
                gap: 12px;
                padding: 16px;
            }

            .stat-value {
                font-size: 24px;
            }

            .stat-label {
                font-size: 12px;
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

        /* Scrollbar Styling - EXACT FROM MARKET HISTORY */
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

    <!-- Navigation Components -->
    <x-left-navigation />
    <div class="container">
        <x-header />
        
        <!-- Header with Integrated Navigation -->
        <header class="main-header">
            <!-- Centered Title -->
            <div class="header-titles">
                <h1>Top-Up History</h1>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Track Your GSCoins Transactions</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            @php
                // Calculate statistics for the current view
                $totalTopups = $topups->count();
                $totalAmount = $topups->sum('amount');
                $totalCoins = $topups->sum('gs_coins');
                $avgAmount = $topups->avg('amount');
                $completedTopups = $topups->whereIn('status', ['success', 'completed'])->count();
                $pendingTopups = $topups->where('status', 'pending')->count();
            @endphp

            @if($topups->isEmpty())
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <h3 class="empty-title">No Top-Up History</h3>
                    <p class="empty-description">You haven't made any top-ups yet. Add funds to your account to get started!</p>
                    <button class="empty-action-btn" onclick="window.location='{{ route('topup.page') }}'">
                        <i class="fas fa-plus-circle"></i> Top Up Now
                    </button>
                </div>
            @else
                <!-- Stats Summary Cards -->
                <div class="stats-summary">
                    <div class="stat-card">
                        <div class="stat-icon total">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ $totalTopups }}</div>
                            <div class="stat-label">Total Top-Ups</div>
                            <div class="stat-amount">Amount: ₱{{ number_format($totalAmount, 2) }}</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon coins">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ number_format($totalCoins) }}</div>
                            <div class="stat-label">Total GSCoins</div>
                            <div class="stat-amount">Completed: {{ $completedTopups }}</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon average">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">₱{{ number_format($avgAmount, 2) }}</div>
                            <div class="stat-label">Average Top-Up</div>
                            <div class="stat-amount">Pending: {{ $pendingTopups }}</div>
                        </div>
                    </div>
                </div>

                <!-- All Top-Ups Section -->
                <div id="all-section" class="history-section active">
                    <div class="section-header">
                        <h2 class="section-title">
                            <i class="fas fa-history"></i> All Top-Ups
                        </h2>
                        <span class="section-count">{{ $totalTopups }} transactions</span>
                    </div>
                    
                    <div class="table-container">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Amount (₱)</th>
                                    <th>GSCoins</th>
                                    <th>Payment Method</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($topups as $topup)
                                <tr class="history-row">
                                    <td class="id-cell">#{{ $topup->id }}</td>
                                    <td class="amount-cell">
                                        <div class="amount-value">
                                            <i class="fas fa-peso-sign"></i>
                                            {{ number_format($topup->amount, 2) }}
                                        </div>
                                    </td>
                                    <td class="coins-cell">
                                        <div class="coins-value">
                                            <i class="fas fa-coins"></i>
                                            {{ number_format($topup->gs_coins) }}
                                        </div>
                                    </td>
                                    <td class="payment-cell">
                                        @if(strtolower($topup->payment_method) === 'gcash')
                                            <span class="payment-badge payment-gcash">
                                                <i class="fas fa-mobile-alt"></i>
                                                GCash
                                            </span>
                                        @elseif(strtolower($topup->payment_method) === 'paypal')
                                            <span class="payment-badge payment-paypal">
                                                <i class="fab fa-paypal"></i>
                                                PayPal
                                            </span>
                                        @else
                                            <span class="payment-badge payment-card">
                                                <i class="fas fa-credit-card"></i>
                                                {{ ucfirst($topup->payment_method) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="status-cell">
                                        @if(in_array(strtolower($topup->status), ['success', 'completed']))
                                            <span class="status status-completed">
                                                <i class="fas fa-check"></i>
                                                Completed
                                            </span>
                                        @elseif($topup->status === 'pending')
                                            <span class="status status-pending">
                                                <i class="fas fa-clock"></i>
                                                Pending
                                            </span>
                                        @else
                                            <span class="status status-failed">
                                                <i class="fas fa-times"></i>
                                                Failed
                                            </span>
                                        @endif
                                    </td>
                                    <td class="date-cell">
                                        <div class="date-value">{{ $topup->created_at ? $topup->created_at->format('M j, Y') : 'Unknown' }}</div>
                                        <div class="time-value">{{ $topup->created_at ? $topup->created_at->format('g:i A') : '' }}</div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        
                        <!-- Mobile Card View -->
                        <div class="mobile-cards">
                            @foreach($topups as $topup)
                                <div class="mobile-card">
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">ID</span>
                                        <span class="mobile-card-value">#{{ $topup->id }}</span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Amount</span>
                                        <div class="mobile-card-value">
                                            <div class="amount-value">
                                                <i class="fas fa-peso-sign"></i>
                                                {{ number_format($topup->amount, 2) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">GSCoins</span>
                                        <div class="mobile-card-value">
                                            <div class="coins-value">
                                                <i class="fas fa-coins"></i>
                                                {{ number_format($topup->gs_coins) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Payment Method</span>
                                        <div class="mobile-card-value">
                                            @if(strtolower($topup->payment_method) === 'gcash')
                                                <span class="payment-badge payment-gcash">
                                                    <i class="fas fa-mobile-alt"></i>
                                                    GCash
                                                </span>
                                            @elseif(strtolower($topup->payment_method) === 'paypal')
                                                <span class="payment-badge payment-paypal">
                                                    <i class="fab fa-paypal"></i>
                                                    PayPal
                                                </span>
                                            @else
                                                <span class="payment-badge payment-card">
                                                    <i class="fas fa-credit-card"></i>
                                                    {{ ucfirst($topup->payment_method) }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Status</span>
                                        <div class="mobile-card-value">
                                            @if(in_array(strtolower($topup->status), ['success', 'completed']))
                                                <span class="status status-completed">
                                                    <i class="fas fa-check"></i>
                                                    Completed
                                                </span>
                                            @elseif($topup->status === 'pending')
                                                <span class="status status-pending">
                                                    <i class="fas fa-clock"></i>
                                                    Pending
                                                </span>
                                            @else
                                                <span class="status status-failed">
                                                    <i class="fas fa-times"></i>
                                                    Failed
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Date</span>
                                        <div class="mobile-card-value">
                                            <div class="date-value">{{ $topup->created_at ? $topup->created_at->format('M j, Y') : 'Unknown' }}</div>
                                            <div class="time-value">{{ $topup->created_at ? $topup->created_at->format('g:i A') : '' }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </main>
    </div>

    <script>
        // Add hover effects and animations
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.history-row');
            rows.forEach(row => {
                row.style.transition = 'transform 0.3s ease'; // Add transition for smooth effect
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    </script>
</body>
</html>