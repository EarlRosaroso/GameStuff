<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameStuff - Top-Up Reports (Admin)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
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

        /* Filters Section */
        .filters-section {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .filters-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
        }

        .filters-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Torus', sans-serif;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-label {
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .filter-select {
            padding: 10px 12px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(196, 43, 72, 0.2);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .filter-btn {
            padding: 10px 20px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
        }

        .filter-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .reset-btn {
            background: var(--card-bg);
            border: 1px solid var(--border);
            color: var(--text);
        }

        .reset-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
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
        .topup-table-container {
            overflow-x: auto;
            border-radius: var(--radius-sm);
        }

        .topup-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            overflow: hidden;
            min-width: 1000px;
        }

        .topup-table th {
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

        .topup-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            font-size: 0.85rem;
        }

        .topup-table tr {
            transition: var(--transition);
        }

        .topup-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
        }

        .topup-table tr:last-child td {
            border-bottom: none;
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

        .status-failed {
            background: var(--danger);
            color: white;
        }

        /* Amount and Coins Styles */
        .amount-value, .coins-value {
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 600;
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

        /* Sortable Headers */
        th.sortable {
            cursor: pointer;
            user-select: none;
            position: relative;
            transition: var(--transition);
        }

        th.sortable:hover {
            background: var(--accent-dark);
        }

        th.sortable::after {
            content: "⬍";
            font-size: 1.2em;
            margin-left: 6px;
            color: #e6edf3;
            transition: transform 0.2s;
        }

        th.sortable.asc::after { 
            content: "▴";
            transform: rotate(0deg); 
        }
        
        th.sortable.desc::after { 
            content: "▾";
            transform: rotate(0deg); 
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
            .topup-table {
                font-size: 0.8rem;
            }
            
            .topup-table th,
            .topup-table td {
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
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .table-container {
                padding: 15px;
            }
            
            .section-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .header-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .back-btn, .stats-btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 640px) {
            /* Hide table on mobile, show cards instead */
            .topup-table {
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
        .topup-table-container::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .topup-table-container::-webkit-scrollbar-track {
            background: var(--card-bg);
            border-radius: 3px;
        }

        .topup-table-container::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 3px;
        }

        .topup-table-container::-webkit-scrollbar-thumb:hover {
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
                    <i class="fas fa-coins"></i> Top-Up Reports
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
            // Calculate stats
            $totalTopups = $topups->count();
            $completedCount = $topups->where('status', 'completed')->count();
            $pendingCount = $topups->where('status', 'pending')->count();
            $failedCount = $topups->where('status', 'failed')->count();
            $totalAmount = $topups->sum('amount');
            $totalCoins = $topups->sum('gs_coins');
            $avgAmount = $topups->count() ? $topups->avg('amount') : 0;
            $avgCoins = $topups->count() ? $topups->avg('gs_coins') : 0;
        @endphp

        <!-- Stats Panel -->
        <div id="stats-panel" class="stats-panel">
            <div class="stat-card">
                <div class="stat-value">{{ $totalTopups }}</div>
                <div class="stat-label">Total Top-Ups</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $completedCount }}</div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $pendingCount }}</div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $failedCount }}</div>
                <div class="stat-label">Failed</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($totalAmount) }}</div>
                <div class="stat-label">Total Amount</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($totalCoins) }}</div>
                <div class="stat-label">Total Coins</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($avgAmount) }}</div>
                <div class="stat-label">Avg Amount</div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <h3 class="filters-title">
                <i class="fas fa-filter"></i> Filter Top-Ups
            </h3>
            <div class="filters-grid">
                <div class="filter-group">
                    <label class="filter-label">Status</label>
                    <select id="status-filter" class="filter-select">
                        <option value="all">All Status</option>
                        <option value="completed">Completed</option>
                        <option value="pending">Pending</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-label">Sort By</label>
                    <select id="sort-filter" class="filter-select">
                        <option value="date-desc">Date (Newest First)</option>
                        <option value="date-asc">Date (Oldest First)</option>
                        <option value="amount-desc">Amount (High to Low)</option>
                        <option value="amount-asc">Amount (Low to High)</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button id="applyFilters" class="filter-btn">
                        <i class="fas fa-check"></i> Apply Filters
                    </button>
                    <button id="resetFilters" class="filter-btn reset-btn">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </div>
        </div>

        @if($topups->isEmpty())
            <div class="table-container">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-list"></i> Top-Up Transactions
                    </h2>
                    <span class="section-count">0 records</span>
                </div>
                <p class="empty-text">No top-up transactions found.</p>
            </div>
        @else
            <!-- Top-Up Table -->
            <div class="table-container">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-list"></i> Top-Up Transactions
                    </h2>
                    <span class="section-count">{{ $totalTopups }} records</span>
                </div>
                
                <div class="topup-table-container">
                    <table class="topup-table" id="topupTable">
                        <thead>
                            <tr>
                                <th class="sortable" data-type="number">ID</th>
                                <th>User ID</th>
                                <th>Username</th>
                                <th class="sortable" data-type="number">Amount</th>
                                <th class="sortable" data-type="number">Coins</th>
                                <th>Status</th>
                                <th class="sortable" data-type="date">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topups as $topup)
                            <tr class="topup-row">
                                <td><strong>#{{ $topup->id }}</strong></td>
                                <td>{{ $topup->user_id }}</td>
                                <td>
                                    @if($topup->user)
                                        <strong>{{ $topup->user->username }}</strong>
                                    @else
                                        <span>N/A</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="amount-value">
                                        <i class="fas fa-peso-sign"></i>
                                        {{ number_format($topup->amount, 2) }}
                                    </div>
                                </td>
                                <td>
                                    <div class="coins-value">
                                        <i class="fas fa-coins"></i>
                                        {{ $topup->gs_coins }}
                                    </div>
                                </td>
                                <td>
                                    @if($topup->status === 'completed')
                                        <span class="status status-completed">
                                            <i class="fas fa-check"></i> Completed
                                        </span>
                                    @elseif($topup->status === 'pending')
                                        <span class="status status-pending">
                                            <i class="fas fa-clock"></i> Pending
                                        </span>
                                    @else
                                        <span class="status status-failed">
                                            <i class="fas fa-times"></i> Failed
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $topup->created_at->format('M j, Y') }}</div>
                                    <div>{{ $topup->created_at->format('g:i A') }}</div>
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
                                    <span class="mobile-card-value"><strong>#{{ $topup->id }}</strong></span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">User ID</span>
                                    <span class="mobile-card-value">{{ $topup->user_id }}</span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Username</span>
                                    <span class="mobile-card-value">
                                        @if($topup->user)
                                            <strong>{{ $topup->user->username }}</strong>
                                        @else
                                            N/A
                                        @endif
                                    </span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Amount</span>
                                    <span class="mobile-card-value">
                                        <div class="amount-value">
                                            <i class="fas fa-peso-sign"></i>
                                            {{ number_format($topup->amount, 2) }}
                                        </div>
                                    </span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Coins</span>
                                    <span class="mobile-card-value">
                                        <div class="coins-value">
                                            <i class="fas fa-coins"></i>
                                            {{ $topup->gs_coins }}
                                        </div>
                                    </span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Status</span>
                                    <span class="mobile-card-value">
                                        @if($topup->status === 'completed')
                                            <span class="status status-completed">
                                                <i class="fas fa-check"></i> Completed
                                            </span>
                                        @elseif($topup->status === 'pending')
                                            <span class="status status-pending">
                                                <i class="fas fa-clock"></i> Pending
                                            </span>
                                        @else
                                            <span class="status status-failed">
                                                <i class="fas fa-times"></i> Failed
                                            </span>
                                        @endif
                                    </span>
                                </div>
                                <div class="mobile-card-row">
                                    <span class="mobile-card-label">Date</span>
                                    <span class="mobile-card-value">
                                        <div>{{ $topup->created_at->format('M j, Y') }}</div>
                                        <div>{{ $topup->created_at->format('g:i A') }}</div>
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const table = document.getElementById("topupTable");
            const tbody = table ? table.querySelector("tbody") : null;
            const originalRows = tbody ? Array.from(tbody.querySelectorAll("tr")) : []; // save original order
            const statusFilter = document.getElementById("status-filter");
            const sortFilter = document.getElementById("sort-filter");
            const applyFiltersBtn = document.getElementById("applyFilters");
            const resetFiltersBtn = document.getElementById("resetFilters");
            const viewStatsBtn = document.getElementById("view-stats-btn");
            const statsPanel = document.getElementById("stats-panel");

            // Toggle stats panel
            if (viewStatsBtn && statsPanel) {
                viewStatsBtn.addEventListener('click', function() {
                    statsPanel.style.display = statsPanel.style.display === 'flex' ? 'none' : 'flex';
                });
            }

            // Sorting functionality
            const getCellValue = (tr, idx, type) => {
                let val = tr.children[idx].innerText.trim();
                if(type === "number") return parseFloat(val.replace(/[₱,]/g,'')) || 0;
                if(type === "date") return new Date(val);
                return val;
            };

            const comparer = (idx, asc, type) => (a, b) => {
                const v1 = getCellValue(a, idx, type);
                const v2 = getCellValue(b, idx, type);
                return (v1 > v2 ? 1 : v1 < v2 ? -1 : 0) * (asc ? 1 : -1);
            };

            if (table) {
                document.querySelectorAll("th.sortable").forEach(th => {
                    let asc = true;
                    th.addEventListener("click", () => {
                        Array.from(tbody.querySelectorAll("tr"))
                            .sort(comparer(Array.from(th.parentNode.children).indexOf(th), asc, th.dataset.type))
                            .forEach(tr => tbody.appendChild(tr));

                        // Reset arrows on all columns
                        table.querySelectorAll("th.sortable").forEach(h => h.classList.remove("asc", "desc"));
                        th.classList.toggle("asc", asc);
                        th.classList.toggle("desc", !asc);

                        asc = !asc;
                    });
                });
            }

            // Filter functionality
            if (applyFiltersBtn && tbody) {
                applyFiltersBtn.addEventListener("click", () => {
                    const status = statusFilter.value;
                    const sort = sortFilter.value;
                    
                    // Apply status filter
                    const rows = tbody.querySelectorAll("tr");
                    
                    rows.forEach(row => {
                        const statusCell = row.querySelector(".status");
                        const rowStatus = statusCell ? 
                            (statusCell.classList.contains("status-completed") ? "completed" : 
                             statusCell.classList.contains("status-pending") ? "pending" : "failed") : "";
                        
                        if (status === "all" || rowStatus === status) {
                            row.style.display = "";
                        } else {
                            row.style.display = "none";
                        }
                    });
                    
                    // Apply sorting
                    let sortIndex, sortAsc, sortType;
                    
                    switch(sort) {
                        case "date-desc":
                            sortIndex = 6; // Date column
                            sortAsc = false;
                            sortType = "date";
                            break;
                        case "date-asc":
                            sortIndex = 6; // Date column
                            sortAsc = true;
                            sortType = "date";
                            break;
                        case "amount-desc":
                            sortIndex = 3; // Amount column
                            sortAsc = false;
                            sortType = "number";
                            break;
                        case "amount-asc":
                            sortIndex = 3; // Amount column
                            sortAsc = true;
                            sortType = "number";
                            break;
                        default:
                            return;
                    }
                    
                    const visibleRows = Array.from(tbody.querySelectorAll("tr")).filter(row => row.style.display !== "none");
                    visibleRows
                        .sort(comparer(sortIndex, sortAsc, sortType))
                        .forEach(tr => tbody.appendChild(tr));
                    
                    // Reset sorting indicators
                    if (table) {
                        table.querySelectorAll("th.sortable").forEach(h => h.classList.remove("asc", "desc"));
                    }
                });
            }

            // Reset Filters button
            if (resetFiltersBtn && tbody) {
                resetFiltersBtn.addEventListener("click", () => {
                    // Reset filters
                    statusFilter.value = "all";
                    sortFilter.value = "date-desc";
                    
                    // Show all rows
                    const rows = tbody.querySelectorAll("tr");
                    rows.forEach(row => row.style.display = "");
                    
                    // Reset to original order
                    originalRows.forEach(tr => tbody.appendChild(tr));
                    
                    // Reset sorting indicators
                    if (table) {
                        table.querySelectorAll("th.sortable").forEach(h => h.classList.remove("asc", "desc"));
                    }
                });
            }

            // Add hover effects to table rows
            document.querySelectorAll('.topup-row').forEach(row => {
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