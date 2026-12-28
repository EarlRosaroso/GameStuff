<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GameStuff - Account Management</title>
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
            --info: #17a2b8;
            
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

        /* Success Message */
        .success {
            background: rgba(40, 167, 69, 0.2);
            color: #d4edda;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--success);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Enhanced Table Container */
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

        .section-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--text);
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Enhanced Table Styles */
        .accounts-table-container {
            overflow-x: auto;
            border-radius: var(--radius-sm);
            position: relative;
        }

        .accounts-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            overflow: hidden;
            min-width: 1200px;
            font-size: 0.9rem;
        }

        .accounts-table th {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            padding: 16px 14px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--accent-dark);
            font-size: 0.85rem;
            position: sticky;
            top: 0;
            z-index: 10;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .accounts-table td {
            padding: 14px 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: var(--text);
            font-size: 0.85rem;
            transition: var(--transition);
        }

        .accounts-table tr {
            transition: var(--transition);
            position: relative;
        }

        .accounts-table tr:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(4px);
        }

        .accounts-table tr:hover td {
            color: var(--text-light);
        }

        .accounts-table tr:last-child td {
            border-bottom: none;
        }

        /* Enhanced Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 8px 14px;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-weight: 500;
            font-size: 0.8rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            min-width: 100px;
            justify-content: center;
        }

        .ban-btn {
            background: var(--danger);
            color: white;
            box-shadow: 0 2px 8px rgba(217, 83, 79, 0.3);
        }

        .ban-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(217, 83, 79, 0.4);
        }

        .unban-btn {
            background: var(--success);
            color: white;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
        }

        .unban-btn:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
        }

        /* Enhanced Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: inline-block;
            text-align: center;
            min-width: 80px;
        }

        .status-active {
            background: var(--success);
            color: white;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
        }

        .status-banned {
            background: var(--danger);
            color: white;
            box-shadow: 0 2px 4px rgba(217, 83, 79, 0.3);
        }

        .status-muted {
            background: var(--warning);
            color: #212529;
            box-shadow: 0 2px 4px rgba(255, 193, 7, 0.3);
        }

        .status-na {
            background: var(--text-muted);
            color: var(--text);
            box-shadow: 0 2px 4px rgba(168, 168, 179, 0.3);
        }

        /* Enhanced Data Display */
        .user-id {
            font-weight: 700;
            color: var(--primary);
            font-size: 0.9rem;
        }

        .username {
            font-weight: 600;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .email {
            color: var(--text-muted);
            font-size: 0.85rem;
            word-break: break-all;
        }

        .coins {
            font-weight: 600;
            color: var(--warning);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .coins i {
            color: var(--warning);
        }

        .locked-coins {
            font-weight: 500;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .locked-coins i {
            color: var(--text-muted);
        }

        .date {
            color: var(--text-muted);
            font-size: 0.8rem;
            white-space: nowrap;
        }

        .steam-id {
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 0.8rem;
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.05);
            padding: 4px 8px;
            border-radius: 4px;
        }

        /* Table Controls */
        .table-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .search-box {
            position: relative;
            min-width: 300px;
        }

        .search-input {
            width: 100%;
            padding: 12px 45px 12px 16px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .search-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        .filter-controls {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 10px 16px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(8px);
            padding: 20px;
            overflow-y: auto;
        }

        .modal-content {
            background: var(--card-bg);
            margin: 50px auto;
            padding: 30px;
            border-radius: var(--radius);
            width: 90%;
            max-width: 600px;
            max-height: calc(100vh - 100px);
            overflow-y: auto;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-lg);
            position: relative;
            animation: modalSlideUp 0.3s ease;
        }

        @keyframes modalSlideUp {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .close {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1.5rem;
            transition: var(--transition);
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            z-index: 10;
        }

        .close:hover {
            color: var(--danger);
            background: rgba(217, 85, 79, 0.1);
        }

        .modal-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.3rem;
            margin-bottom: 15px;
            color: var(--text-light);
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
        }

        .modal-user-info {
            background: var(--card-bg-light);
            padding: 15px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            margin-bottom: 20px;
        }

        .modal-user-info p {
            margin-bottom: 5px;
        }

        .modal-fieldset {
            margin-bottom: 20px;
            border: none;
        }

        .modal-legend {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modal-label {
            display: block;
            margin-bottom: 8px;
            color: var(--text);
        }

        .modal-checkbox {
            margin-right: 8px;
        }

        .modal-select, .modal-textarea {
            width: 100%;
            padding: 12px 16px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 0.9rem;
            transition: var(--transition);
            margin-bottom: 10px;
            font-family: 'Inter', sans-serif;
        }

        .modal-select:focus, .modal-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .modal-submit-btn {
            width: 100%;
            padding: 13px 24px;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: var(--transition);
            margin-top: 10px;
            box-shadow: 0 4px 12px rgba(217, 83, 79, 0.3);
        }

        .modal-submit-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(217, 83, 79, 0.4);
        }

        .reverse-submit-btn {
            background: var(--success);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .reverse-submit-btn:hover {
            background: #218838;
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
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

        /* Responsive Design */
        @media (max-width: 1024px) {
            .accounts-table {
                font-size: 0.8rem;
            }
            
            .accounts-table th,
            .accounts-table td {
                padding: 12px 10px;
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
            
            .table-container {
                padding: 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
            }
            
            .table-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                min-width: auto;
            }
        }

        @media (max-width: 640px) {
            /* Hide table on mobile, show cards instead */
            .accounts-table {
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
            
            .modal-content {
                padding: 20px;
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
        .accounts-table-container::-webkit-scrollbar,
        .modal-content::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .accounts-table-container::-webkit-scrollbar-track,
        .modal-content::-webkit-scrollbar-track {
            background: var(--card-bg);
            border-radius: 3px;
        }

        .accounts-table-container::-webkit-scrollbar-thumb,
        .modal-content::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 3px;
        }

        .accounts-table-container::-webkit-scrollbar-thumb:hover,
        .modal-content::-webkit-scrollbar-thumb:hover {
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
                    <i class="fas fa-users-cog"></i> User Account Management
                </h1>
                <div class="admin-badge">
                    <i class="fas fa-shield-alt"></i>
                    Administrator
                </div>
            </div>

            <a href="{{ route('admin.dashboard') }}" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        @if(session('success'))
        <div class="success">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
        @endif

        <!-- Accounts Table -->
        <div class="table-container">
            <h2 class="section-title">
                <i class="fas fa-list"></i> User Accounts
            </h2>
            
            <!-- Table Controls -->
            <div class="table-controls">
                <div class="search-box">
                    <input type="text" class="search-input" placeholder="Search users..." id="searchInput">
                    <i class="fas fa-search search-icon"></i>
                </div>
                <div class="filter-controls">
                    <select class="filter-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="banned">Banned</option>
                        <option value="muted">Muted</option>
                    </select>
                    <select class="filter-select" id="sortFilter">
                        <option value="newest">Newest First</option>
                        <option value="oldest">Oldest First</option>
                        <option value="coins_high">Most Coins</option>
                        <option value="coins_low">Least Coins</option>
                    </select>
                </div>
            </div>
            
            <div class="accounts-table-container">
                <table class="accounts-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Balance</th>
                            <th>Ban Status</th>
                            <th>Account Status</th>
                            <th>Created</th>
                            <th>Steam ID</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                        <tr>
                            <td>
                                <div class="username">
                                    <div class="user-avatar">
                                        {{ substr($user->username ?? $user->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div><strong>{{ $user->username ?? $user->name }}</strong></div>
                                        <div class="user-id">#{{ $user->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="email">{{ $user->email }}</div>
                            </td>
                            <td>
                                <div class="coins">
                                    <i class="fas fa-coins"></i>
                                    {{ number_format($user->gs_coins) }}
                                </div>
                                <div class="locked-coins">
                                    <i class="fas fa-lock"></i>
                                    {{ number_format($user->locked_gscoins) }}
                                </div>
                            </td>
                            <td>
                                @if($user->is_muted == 0 && $user->trade_disabled == 0)
                                    <span class="status-badge status-na">Clean</span>
                                @elseif($user->is_muted == 1 && $user->trade_disabled == 1)
                                    <span class="status-badge status-banned">Full Ban</span>
                                @elseif($user->is_muted == 1)
                                    <span class="status-badge status-muted">Muted</span>
                                @elseif($user->trade_disabled == 1)
                                    <span class="status-badge status-banned">Trade Ban</span>
                                @endif
                            </td>
                            <td>
                                @if($user->account_status && $user->account_status !== 'Active')
                                    <span class="status-badge status-muted">{{ $user->account_status }}</span>
                                @else
                                    <span class="status-badge status-active">Active</span>
                                @endif
                            </td>
                            <td>
                                <div class="date">{{ $user->created_at->format('M j, Y') }}</div>
                                <div class="date" style="font-size: 0.75rem; color: var(--text-muted);">
                                    {{ $user->created_at->format('g:i A') }}
                                </div>
                            </td>
                            <td>
                                <div class="steam-id">{{ $user->steam_id ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn ban-btn" data-user='@json($user)'>
                                        <i class="fas fa-ban"></i> Ban
                                    </button>
                                    <button class="action-btn unban-btn" data-user='@json($user)'>
                                        <i class="fas fa-undo"></i> Reverse
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                
                <!-- Mobile Card View -->
                <div class="mobile-cards">
                    @foreach($users as $user)
                        <div class="mobile-card">
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">User</span>
                                <span class="mobile-card-value">
                                    <strong>{{ $user->username ?? $user->name }}</strong><br>
                                    <small>#{{ $user->id }}</small>
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Email</span>
                                <span class="mobile-card-value">{{ $user->email }}</span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Balance</span>
                                <span class="mobile-card-value">
                                    <div class="coins">
                                        <i class="fas fa-coins"></i>
                                        {{ number_format($user->gs_coins) }}
                                    </div>
                                    <div class="locked-coins">
                                        <i class="fas fa-lock"></i>
                                        {{ number_format($user->locked_gscoins) }}
                                    </div>
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Ban Status</span>
                                <span class="mobile-card-value">
                                    @if($user->is_muted == 0 && $user->trade_disabled == 0)
                                        <span class="status-badge status-na">Clean</span>
                                    @elseif($user->is_muted == 1 && $user->trade_disabled == 1)
                                        <span class="status-badge status-banned">Full Ban</span>
                                    @elseif($user->is_muted == 1)
                                        <span class="status-badge status-muted">Muted</span>
                                    @elseif($user->trade_disabled == 1)
                                        <span class="status-badge status-banned">Trade Ban</span>
                                    @endif
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Account Status</span>
                                <span class="mobile-card-value">
                                    @if($user->account_status && $user->account_status !== 'Active')
                                        <span class="status-badge status-muted">{{ $user->account_status }}</span>
                                    @else
                                        <span class="status-badge status-active">Active</span>
                                    @endif
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Created</span>
                                <span class="mobile-card-value">{{ $user->created_at->format('M j, Y g:i A') }}</span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Steam ID</span>
                                <span class="mobile-card-value">{{ $user->steam_id ?? 'N/A' }}</span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Actions</span>
                                <div class="mobile-card-value">
                                    <div class="action-buttons">
                                        <button class="action-btn ban-btn" data-user='@json($user)'>
                                            <i class="fas fa-ban"></i> Ban
                                        </button>
                                        <button class="action-btn unban-btn" data-user='@json($user)'>
                                            <i class="fas fa-undo"></i> Reverse
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Ban / Trade Modal -->
    <div id="banModal" class="modal">
        <div class="modal-content">
            <button class="close">&times;</button>
            <h3 class="modal-title">
                <i class="fas fa-ban"></i> Ban / Trade Action
            </h3>
            
            <div class="modal-user-info" id="modalUserInfo"></div>

            <form id="banForm" method="POST">
                @csrf
                <input type="hidden" name="user_id" id="modalUserId">

                <!-- Ban Types -->
                <fieldset class="modal-fieldset">
                    <legend class="modal-legend">
                        <i class="fas fa-tasks"></i> Select Action(s)
                    </legend>
                    <label class="modal-label">
                        <input type="checkbox" name="ban_types[]" value="mute" class="modal-checkbox"> Global Mute
                    </label>
                    <label class="modal-label">
                        <input type="checkbox" name="ban_types[]" value="trade" class="modal-checkbox"> Disable Trade
                    </label>
                </fieldset>

                <!-- Mute Options -->
                <fieldset class="modal-fieldset">
                    <legend class="modal-legend">
                        <i class="fas fa-volume-mute"></i> Mute Options
                    </legend>
                    <label class="modal-label">Reason:</label>
                    <select name="mute_reason" class="modal-select">
                        <option value="Harassment/Abuse">Harassment/Abuse</option>
                        <option value="Fraud/Scamming">Fraud/Scamming</option>
                        <option value="Impersonation">Impersonation</option>
                        <option value="Inappropriate Content">Inappropriate Content</option>
                    </select>
                    <label class="modal-label">Duration:</label>
                    <select name="mute_duration" class="modal-select">
                        <option value="1">1 Day</option>
                        <option value="3">3 Days</option>
                        <option value="7">1 Week</option>
                        <option value="30">1 Month</option>
                        <option value="0">Permanent</option>
                    </select>
                </fieldset>

                <!-- Trade Options -->
                <fieldset class="modal-fieldset">
                    <legend class="modal-legend">
                        <i class="fas fa-exchange-alt"></i> Trade Options
                    </legend>
                    <label class="modal-label">Reason:</label>
                    <select name="trade_reason" class="modal-select">
                        <option value="Abuse">Abuse</option>
                        <option value="Fraudulent Activity">Fraudulent Activity</option>
                    </select>
                    <label class="modal-label">Duration:</label>
                    <select name="trade_duration" class="modal-select">
                        <option value="1">1 Day</option>
                        <option value="3">3 Days</option>
                        <option value="7">1 Week</option>
                        <option value="30">1 Month</option>
                        <option value="0">Permanent</option>
                    </select>
                </fieldset>

                <button type="submit" class="modal-submit-btn">
                    <i class="fas fa-check"></i> Apply Ban 
                </button>
            </form>
        </div>
    </div>

    <!-- Reverse Ban Modal -->
    <div id="reverseBanModal" class="modal">
        <div class="modal-content">
            <button class="close">&times;</button>
            <h3 class="modal-title">
                <i class="fas fa-undo"></i> Reverse Ban
            </h3>
            
            <div class="modal-user-info" id="reverseModalUserInfo"></div>

            <form id="reverseBanForm" method="POST">
                @csrf
                <input type="hidden" name="user_id" id="reverseModalUserId">

                <div id="reverseBansContainer"></div>

                <button type="submit" class="modal-submit-btn reverse-submit-btn">
                    <i class="fas fa-check"></i> Reverse Selected Ban(s)
                </button>
            </form>
        </div>
    </div>

<script src="{{ asset('js/escape-html.js') }}"></script>
<script>
const modal = document.getElementById('banModal');
const closeModal = document.querySelector('#banModal .close');
const modalUserInfo = document.getElementById('modalUserInfo');
const modalUserId = document.getElementById('modalUserId');
const banForm = document.getElementById('banForm');

const reverseModal = document.getElementById('reverseBanModal');
const closeReverseModal = document.querySelector('#reverseBanModal .close');
const reverseModalUserInfo = document.getElementById('reverseModalUserInfo');
const reverseModalUserId = document.getElementById('reverseModalUserId');
const reverseBanForm = document.getElementById('reverseBanForm');
const reverseBanCheckboxes = document.getElementById('reverseBansContainer');

// Table filtering and search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const sortFilter = document.getElementById('sortFilter');
    const tableRows = document.querySelectorAll('.accounts-table tbody tr, .mobile-card');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        const statusValue = statusFilter.value;
        const sortValue = sortFilter.value;

        tableRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const statusBadge = row.querySelector('.status-badge');
            const status = statusBadge ? statusBadge.textContent.toLowerCase() : '';
            
            let matchesSearch = text.includes(searchTerm);
            let matchesStatus = !statusValue || 
                (statusValue === 'active' && status.includes('active')) ||
                (statusValue === 'banned' && (status.includes('ban') || status.includes('banned'))) ||
                (statusValue === 'muted' && status.includes('muted'));

            if (matchesSearch && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    searchInput.addEventListener('input', filterTable);
    statusFilter.addEventListener('change', filterTable);
    sortFilter.addEventListener('change', filterTable);
});

// View User Details Function
function viewUserDetails(userId) {
    alert(`View details for user ID: ${userId}\nThis would open a detailed user profile modal.`);
    // In a real implementation, you would fetch user details and show them in a modal
}

// Open Ban modal
document.querySelectorAll('.ban-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const user = JSON.parse(btn.getAttribute('data-user'));
        modalUserInfo.innerHTML = `
            <p><strong>ID:</strong> ${user.id}</p>
            <p><strong>Username:</strong> ${escapeHtml(user.username || user.name)}</p>
            <p><strong>Email:</strong> ${escapeHtml(user.email)}</p>
            <p><strong>GS Coins:</strong> ${user.gs_coins}</p>
            <p><strong>Locked GS Coins:</strong> ${user.locked_gscoins}</p>
            <p><strong>Steam ID:</strong> ${escapeHtml(user.steam_id ?? 'N/A')}</p>
        `;
        modalUserId.value = user.id;
        banForm.action = `/admin/accounts/${user.id}/apply-ban`;
        modal.style.display = 'block';
    });
});

// Open Reverse Ban modal
document.querySelectorAll('.unban-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const user = JSON.parse(btn.getAttribute('data-user'));

        reverseModalUserInfo.innerHTML = `
            <p><strong>ID:</strong> ${user.id}</p>
            <p><strong>Username:</strong> ${escapeHtml(user.username || user.name)}</p>
            <p><strong>Email:</strong> ${escapeHtml(user.email)}</p>
            <p><strong>GS Coins:</strong> ${user.gs_coins}</p>
            <p><strong>Locked GS Coins:</strong> ${user.locked_gscoins}</p>
            <p><strong>Steam ID:</strong> ${escapeHtml(user.steam_id ?? 'N/A')}</p>
        `;
        reverseModalUserId.value = user.id;

        // Clear previous checkboxes
        reverseBanCheckboxes.innerHTML = '';

        if (user.active_bans) {
            // Global Mute
            if (user.active_bans.mute) {
                const mute = user.active_bans.mute;
                reverseBanCheckboxes.innerHTML += `
                    <label class="modal-label">
                        <input type="checkbox" name="reverse_types[]" value="mute" class="modal-checkbox">
                        <strong>Global Mute</strong><br>
                        Reason: ${escapeHtml(mute.reason ?? 'N/A')}<br>
                        Duration: ${mute.expires_at ?? 'Permanent'}
                    </label>
                `;
            } else {
                reverseBanCheckboxes.innerHTML += `<p>Global Mute: N/A</p>`;
            }

            // Trade Ban
            if (user.active_bans.trade) {
                const trade = user.active_bans.trade;
                reverseBanCheckboxes.innerHTML += `
                    <label class="modal-label">
                        <input type="checkbox" name="reverse_types[]" value="trade" class="modal-checkbox">
                        <strong>Trade Ban</strong><br>
                        Reason: ${escapeHtml(trade.reason ?? 'N/A')}<br>
                        Duration: ${trade.expires_at ?? 'Permanent'}
                    </label>
                `;
            } else {
                reverseBanCheckboxes.innerHTML += `<p>Trade Ban: N/A</p>`;
            }
        } else {
            reverseBanCheckboxes.innerHTML = `<p>No active bans.</p>`;
        }

        reverseBanForm.action = `/admin/accounts/${user.id}/reverse-ban`;
        reverseModal.style.display = 'block';
    });
});

// Ban form confirmation
banForm.addEventListener('submit', function(e) {
    const checked = document.querySelectorAll('input[name="ban_types[]"]:checked');
    if (checked.length === 0) {
        e.preventDefault();
        alert('Please select at least one ban type (Global Mute or Disable Trade).');
        return;
    }

    const confirmed = confirm('Are you sure you want to apply the selected ban(s)? This action cannot be undone.');
    if (!confirmed) {
        e.preventDefault();
    }
});

// Reverse Ban form confirmation
reverseBanForm.addEventListener('submit', function(e) {
    const checked = document.querySelectorAll('input[name="reverse_types[]"]:checked');
    
    if (checked.length === 0) {
        e.preventDefault();
        alert('Please select at least one ban to reverse.');
        return;
    }

    const confirmed = confirm('Are you sure you want to reverse the selected ban(s)? This action cannot be undone.');
    if (!confirmed) {
        e.preventDefault();
    }
});

// Close modals
closeModal.onclick = () => modal.style.display = 'none';
closeReverseModal.onclick = () => reverseModal.style.display = 'none';
window.onclick = e => {
    if (e.target === modal) modal.style.display = 'none';
    if (e.target === reverseModal) reverseModal.style.display = 'none';
};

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
</script>
</body>
</html>