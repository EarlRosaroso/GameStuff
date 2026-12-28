<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GameStuff - User Reports</title>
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

        /* Stats Overview */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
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
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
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
        .reports-table-container {
            overflow-x: auto;
            border-radius: var(--radius-sm);
            position: relative;
        }

        .reports-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            overflow: hidden;
            min-width: 1200px;
            font-size: 0.9rem;
        }

        .reports-table th {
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

        .reports-table td {
            padding: 14px 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: var(--text);
            font-size: 0.85rem;
            transition: var(--transition);
        }

        .reports-table tr {
            transition: var(--transition);
            position: relative;
        }

        .reports-table tr:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(4px);
        }

        .reports-table tr:hover td {
            color: var(--text-light);
        }

        .reports-table tr:last-child td {
            border-bottom: none;
        }

        /* Highlight user reports */
        .user-report {
            background: rgba(255, 193, 7, 0.1);
        }

        .user-report:hover {
            background: rgba(255, 193, 7, 0.15);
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

        .respond-btn {
            background: var(--accent);
            color: white;
            box-shadow: 0 2px 8px rgba(92, 68, 169, 0.3);
        }

        .respond-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.4);
        }

        .close-btn {
            background: var(--success);
            color: white;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
        }

        .close-btn:hover {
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

        .status-ongoing {
            background: var(--warning);
            color: #212529;
            box-shadow: 0 2px 4px rgba(255, 193, 7, 0.3);
        }

        .status-closed {
            background: var(--success);
            color: white;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
        }

        /* Link Styles */
        .description-link, .evidence-link {
            color: var(--primary);
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .description-link:hover, .evidence-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .no-evidence {
            color: var(--text-muted);
            font-style: italic;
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

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            margin: 20px 0;
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            color: var(--text-muted);
        }

        .empty-title {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: var(--text-light);
        }

        .empty-description {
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

        .mobile-card-value.item-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
        }

        .mobile-card-value.item-rarity {
            font-size: 13px;
            color: var(--text-muted);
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

        .modal-description {
            white-space: pre-wrap;
            line-height: 1.5;
            color: var(--text);
            background: var(--card-bg-light);
            padding: 15px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            max-height: 400px;
            overflow-y: auto;
        }

        /* Enhanced Modal Form Elements */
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

        .modal-select, .modal-textarea, .modal-input {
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

        .modal-select:focus, .modal-textarea:focus, .modal-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .modal-submit-btn {
            width: 100%;
            padding: 13px 24px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: var(--transition);
            margin-top: 10px;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .modal-submit-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .close-submit-btn {
            background: var(--success);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .close-submit-btn:hover {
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

        /* Responsive Design */
        @media (max-width: 1024px) {
            .reports-table {
                font-size: 0.8rem;
            }
            
            .reports-table th,
            .reports-table td {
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
            .reports-table {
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
        .reports-table-container::-webkit-scrollbar,
        .modal-content::-webkit-scrollbar,
        .modal-description::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .reports-table-container::-webkit-scrollbar-track,
        .modal-content::-webkit-scrollbar-track,
        .modal-description::-webkit-scrollbar-track {
            background: var(--card-bg);
            border-radius: 3px;
        }

        .reports-table-container::-webkit-scrollbar-thumb,
        .modal-content::-webkit-scrollbar-thumb,
        .modal-description::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 3px;
        }

        .reports-table-container::-webkit-scrollbar-thumb:hover,
        .modal-content::-webkit-scrollbar-thumb:hover,
        .modal-description::-webkit-scrollbar-thumb:hover {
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
                    <i class="fas fa-flag"></i> User Reports Management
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

        <!-- Stats Overview -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-value">{{ $reports->count() }}</div>
                <div class="stat-label">Total Reports</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $reports->where('status', 0)->count() }}</div>
                <div class="stat-label">Pending Review</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $reports->where('status', 1)->count() }}</div>
                <div class="stat-label">Resolved</div>
            </div>
        </div>

        <!-- Reports Table -->
        <div class="table-container">
            <h2 class="section-title">
                <i class="fas fa-list"></i> All User Reports
            </h2>
            
            <!-- Table Controls -->
            <div class="table-controls">
                <div class="search-box">
                    <input type="text" class="search-input" placeholder="Search reports..." id="searchInput">
                    <i class="fas fa-search search-icon"></i>
                </div>
                <div class="filter-controls">
                    <select class="filter-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="closed">Closed</option>
                    </select>
                    <select class="filter-select" id="typeFilter">
                        <option value="">All Types</option>
                        <option value="harassment">Harassment</option>
                        <option value="fraud">Fraud</option>
                        <option value="spam">Spam</option>
                        <option value="impersonation">Impersonation</option>
                        <option value="inappropriate_content">Inappropriate Content</option>
                    </select>
                </div>
            </div>
            
            <div class="reports-table-container">
                <table class="reports-table">
                    <thead>
                        <tr>
                            <th>Report ID</th>
                            <th>Type</th>
                            <th>Submitter ID</th>
                            <th>Submitter Username</th>
                            <th>Reported User ID</th>
                            <th>Reported Username</th>
                            <th>Description</th>
                            <th>Evidence</th>
                            <th>Date</th>
                            <th>Actions</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reports as $report)
                            @php
                                $isUserReport = in_array($report->type, ['harassment','fraud','spam','impersonation','inappropriate_content']);
                            @endphp
                            <tr class="{{ $isUserReport ? 'user-report' : '' }}">
                                <td><strong>#{{ $report->id }}</strong></td>
                                <td>
                                    <span style="text-transform: capitalize;">
                                        {{ ucfirst(str_replace('_', ' ', $report->type)) }}
                                    </span>
                                </td>
                                <td>{{ $report->user?->id ?? 'N/A' }}</td>
                                <td>
                                    @if($report->user)
                                        <strong>{{ $report->user->username }}</strong>
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td>{{ $isUserReport && $report->reported_user_id ? $report->reported_user_id : 'N/A' }}</td>
                                <td>
                                    @if($isUserReport && $report->reportedUser?->username)
                                        <strong>{{ $report->reportedUser->username }}</strong>
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td>
                                    <a href="#" 
                                    class="description-link" 
                                    data-description="{{ $report->description }}"
                                    data-report-id="{{ $report->id }}">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                                <td>
                                    @if($report->image_url)
                                        <a class="evidence-link"
                                        href="{{ asset('storage/' . $report->image_url) }}"
                                        data-report-id="{{ $report->id }}">
                                        <i class="fas fa-image"></i> View
                                        </a>
                                    @else
                                        <span class="no-evidence">None</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="date">{{ $report->created_at->format('M j, Y') }}</div>
                                    <div class="date" style="font-size: 0.75rem; color: var(--text-muted);">
                                        {{ $report->created_at->format('g:i A') }}
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button 
                                            class="action-btn respond-btn" 
                                            data-report='@json($report)'
                                            @if($report->status == 1)
                                                disabled style="opacity:0.5; cursor:not-allowed;"
                                            @endif
                                        >
                                            <i class="fas fa-reply"></i> {{ $report->status == 1 ? 'Responded' : 'Respond' }}
                                        </button>
                                        <button 
                                            class="action-btn close-btn" 
                                            data-report='@json($report)'
                                            @if($report->status == 1)
                                                disabled style="opacity:0.5; cursor:not-allowed;"
                                            @endif
                                        >
                                            <i class="fas fa-check"></i> {{ $report->status == 1 ? 'Closed' : 'Close' }}
                                        </button>
                                    </div>
                                </td>
                                <td>
                                    @if($report->status == 0)
                                        <span class="status-badge status-ongoing">Ongoing</span>
                                    @else
                                        <span class="status-badge status-closed">Closed</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11">
                                    <div class="empty-state">
                                        <i class="fas fa-flag empty-icon"></i>
                                        <h3 class="empty-title">No Reports Found</h3>
                                        <p class="empty-description">There are no user reports to display at this time.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                
                <!-- Mobile Card View -->
                <div class="mobile-cards">
                    @forelse($reports as $report)
                        @php
                            $isUserReport = in_array($report->type, ['harassment','fraud','spam','impersonation','inappropriate_content']);
                        @endphp
                        <div class="mobile-card {{ $isUserReport ? 'user-report' : '' }}">
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Report ID</span>
                                <span class="mobile-card-value"><strong>#{{ $report->id }}</strong></span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Type</span>
                                <span class="mobile-card-value">
                                    {{ ucfirst(str_replace('_', ' ', $report->type)) }}
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Submitter</span>
                                <span class="mobile-card-value">
                                    @if($report->user)
                                        <strong>{{ $report->user->username }}</strong> ({{ $report->user->id }})
                                    @else
                                        N/A
                                    @endif
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Reported User</span>
                                <span class="mobile-card-value">
                                    @if($isUserReport && $report->reportedUser?->username)
                                        <strong>{{ $report->reportedUser->username }}</strong> ({{ $report->reported_user_id }})
                                    @else
                                        N/A
                                    @endif
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Description</span>
                                <span class="mobile-card-value">
                                    <a href="#" 
                                    class="description-link" 
                                    data-description="{{ $report->description }}"
                                    data-report-id="{{ $report->id }}">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Evidence</span>
                                <span class="mobile-card-value">
                                    @if($report->image_url)
                                        <a class="evidence-link"
                                        href="{{ asset('storage/' . $report->image_url) }}"
                                        data-report-id="{{ $report->id }}">
                                        <i class="fas fa-image"></i> View
                                        </a>
                                    @else
                                        <span class="no-evidence">None</span>
                                    @endif
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Date</span>
                                <span class="mobile-card-value">
                                    <div>{{ $report->created_at->format('M j, Y') }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        {{ $report->created_at->format('g:i A') }}
                                    </div>
                                </span>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Actions</span>
                                <div class="mobile-card-value">
                                    <div class="action-buttons">
                                        <button 
                                            class="action-btn respond-btn" 
                                            data-report='@json($report)'
                                            @if($report->status == 1)
                                                disabled style="opacity:0.5; cursor:not-allowed;"
                                            @endif
                                        >
                                            <i class="fas fa-reply"></i> {{ $report->status == 1 ? 'Responded' : 'Respond' }}
                                        </button>
                                        <button 
                                            class="action-btn close-btn" 
                                            data-report='@json($report)'
                                            @if($report->status == 1)
                                                disabled style="opacity:0.5; cursor:not-allowed;"
                                            @endif
                                        >
                                            <i class="fas fa-check"></i> {{ $report->status == 1 ? 'Closed' : 'Close' }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="mobile-card-row">
                                <span class="mobile-card-label">Status</span>
                                <span class="mobile-card-value">
                                    @if($report->status == 0)
                                        <span class="status-badge status-ongoing">Ongoing</span>
                                    @else
                                        <span class="status-badge status-closed">Closed</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i class="fas fa-flag empty-icon"></i>
                            <h3 class="empty-title">No Reports Found</h3>
                            <p class="empty-description">There are no user reports to display at this time.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Description Modal -->
    <div id="descriptionModal" class="modal">
        <div class="modal-content">
            <button class="close">&times;</button>
            <h3 class="modal-title" id="descriptionHeader">
                <i class="fas fa-align-left"></i> Report Description
            </h3>
            <div class="modal-description" id="modalDescription"></div>
        </div>
    </div>

    <!-- Enhanced Respond Modal -->
    <div id="respondModal" class="modal">
        <div class="modal-content">
            <button class="close">&times;</button>
            <h3 class="modal-title">
                <i class="fas fa-reply"></i> Respond to Report
            </h3>
            
            <div class="modal-user-info" id="respondModalUserInfo"></div>

            <form id="respondForm" method="POST">
                @csrf
                <input type="hidden" name="report_id" id="respondModalReportId">

                <fieldset class="modal-fieldset">
                    <legend class="modal-legend">
                        <i class="fas fa-comment-alt"></i> Response Details
                    </legend>
                    
                    <label class="modal-label">Response Type:</label>
                    <select name="response_type" class="modal-select" id="responseType">
                        <option value="acknowledgment">Acknowledgment</option>
                        <option value="follow_up">Follow-up Request</option>
                        <option value="resolution">Resolution Notice</option>
                        <option value="warning">Warning Issued</option>
                        <option value="information">Information Request</option>
                    </select>

                    <label class="modal-label">Subject:</label>
                    <input type="text" name="response_subject" class="modal-input" id="responseSubject" placeholder="Enter response subject...">

                    <label class="modal-label">Message:</label>
                    <textarea name="response_message" class="modal-textarea" id="respondMessage" 
                              placeholder="Type your detailed response here..." rows="6"></textarea>

                    <label class="modal-label">
                        <input type="checkbox" name="notify_user" class="modal-checkbox" checked>
                        Notify the user via email
                    </label>

                    <label class="modal-label">
                        <input type="checkbox" name="add_note" class="modal-checkbox">
                        Add internal note only (no user notification)
                    </label>
                </fieldset>

                <button type="submit" class="modal-submit-btn">
                    <i class="fas fa-paper-plane"></i> Send Response
                </button>
            </form>
        </div>
    </div>

    <!-- Close Report Modal -->
    <div id="closeReportModal" class="modal">
        <div class="modal-content">
            <button class="close">&times;</button>
            <h3 class="modal-title">
                <i class="fas fa-check-circle"></i> Close Report
            </h3>
            
            <div class="modal-user-info" id="closeModalUserInfo"></div>

            <form id="closeReportForm" method="POST">
                @csrf
                <input type="hidden" name="report_id" id="closeModalReportId">

                <fieldset class="modal-fieldset">
                    <legend class="modal-legend">
                        <i class="fas fa-tasks"></i> Resolution Details
                    </legend>
                    
                    <label class="modal-label">Resolution Type:</label>
                    <select name="resolution_type" class="modal-select" id="resolutionType">
                        <option value="resolved">Resolved - Action Taken</option>
                        <option value="dismissed">Dismissed - No Action Needed</option>
                        <option value="duplicate">Duplicate Report</option>
                        <option value="false_report">False Report</option>
                        <option value="user_warned">User Warned</option>
                        <option value="user_suspended">User Suspended</option>
                    </select>

                    <label class="modal-label">Resolution Notes:</label>
                    <textarea name="resolution_notes" class="modal-textarea" id="resolutionNotes" 
                              placeholder="Add internal notes about how this report was resolved..." rows="4"></textarea>

                    <label class="modal-label">Actions Taken:</label>
                    <div style="margin-bottom: 10px;">
                        <label class="modal-label">
                            <input type="checkbox" name="actions_taken[]" value="warned_user" class="modal-checkbox">
                            Warned reported user
                        </label>
                        <label class="modal-label">
                            <input type="checkbox" name="actions_taken[]" value="suspended_user" class="modal-checkbox">
                            Suspended reported user
                        </label>
                        <label class="modal-label">
                            <input type="checkbox" name="actions_taken[]" value="removed_content" class="modal-checkbox">
                            Removed inappropriate content
                        </label>
                        <label class="modal-label">
                            <input type="checkbox" name="actions_taken[]" value="notified_submitter" class="modal-checkbox">
                            Notified submitter
                        </label>
                    </div>

                    <label class="modal-label">
                        <input type="checkbox" name="prevent_reopen" class="modal-checkbox" checked>
                        Prevent report from being reopened
                    </label>
                </fieldset>

                <button type="submit" class="modal-submit-btn close-submit-btn">
                    <i class="fas fa-check"></i> Close Report
                </button>
            </form>
        </div>
    </div>

    <!-- Evidence Modal -->
    <div id="evidenceModal" class="modal">
        <div class="modal-content" style="text-align: center; max-width: 90%;">
            <button class="close">&times;</button>
            <h3 class="modal-title" id="evidenceHeader">
                <i class="fas fa-image"></i> Evidence
            </h3>
            <img id="evidenceImage" style="max-width: 100%; max-height: 70vh; border-radius: var(--radius-sm);">
        </div>
    </div>

<script src="{{ asset('js/escape-html.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // --- Table filtering and search functionality ---
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const typeFilter = document.getElementById('typeFilter');
    const tableRows = document.querySelectorAll('.reports-table tbody tr, .mobile-card');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        const statusValue = statusFilter.value;
        const typeValue = typeFilter.value;

        tableRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const statusBadge = row.querySelector('.status-badge');
            const status = statusBadge ? statusBadge.textContent.toLowerCase() : '';
            const typeCell = row.querySelector('td:nth-child(2)') || row.querySelector('.mobile-card-row:nth-child(2) .mobile-card-value');
            const type = typeCell ? typeCell.textContent.toLowerCase() : '';
            
            let matchesSearch = text.includes(searchTerm);
            let matchesStatus = !statusValue || 
                (statusValue === 'ongoing' && status.includes('ongoing')) ||
                (statusValue === 'closed' && status.includes('closed'));
            let matchesType = !typeValue || type.includes(typeValue);

            if (matchesSearch && matchesStatus && matchesType) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    searchInput.addEventListener('input', filterTable);
    statusFilter.addEventListener('change', filterTable);
    typeFilter.addEventListener('change', filterTable);

    // --- Description Modal ---
    const descriptionModal = document.getElementById('descriptionModal');
    const modalDesc = document.getElementById('modalDescription');
    const descriptionHeader = document.getElementById('descriptionHeader');
    const closeDescriptionModal = descriptionModal.querySelector('.close');

    document.querySelectorAll('.description-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();

            const description = this.dataset.description || 'No description provided.';
            const reportId = this.dataset.reportId || 'Unknown';

            descriptionHeader.innerHTML = `<i class="fas fa-align-left"></i> Report Description for Report #${reportId}`;
            modalDesc.textContent = description;

            descriptionModal.style.display = 'block';
        });
    });

    closeDescriptionModal.addEventListener('click', () => descriptionModal.style.display = 'none');
    window.addEventListener('click', e => { if (e.target === descriptionModal) descriptionModal.style.display = 'none'; });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') descriptionModal.style.display = 'none'; });

    // --- Evidence Image Modal ---
    const evidenceModal = document.getElementById('evidenceModal');
    const evidenceImage = document.getElementById('evidenceImage');
    const evidenceHeader = document.getElementById('evidenceHeader');
    const closeEvidenceModal = evidenceModal.querySelector('.close');

    document.querySelectorAll('.evidence-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const imageUrl = this.getAttribute('href');
            const reportId = this.dataset.reportId || 'Unknown';

            evidenceHeader.innerHTML = `<i class="fas fa-image"></i> Evidence for Report #${reportId}`;
            evidenceImage.src = imageUrl;
            evidenceModal.style.display = 'block';
        });
    });

    closeEvidenceModal.addEventListener('click', () => evidenceModal.style.display = 'none');
    window.addEventListener('click', e => { if (e.target === evidenceModal) evidenceModal.style.display = 'none'; });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') evidenceModal.style.display = 'none'; });

    // --- Enhanced Respond Modal ---
    const respondModal = document.getElementById('respondModal');
    const respondModalUserInfo = document.getElementById('respondModalUserInfo');
    const respondModalReportId = document.getElementById('respondModalReportId');
    const respondForm = document.getElementById('respondForm');
    const responseType = document.getElementById('responseType');
    const responseSubject = document.getElementById('responseSubject');
    const closeRespondModal = respondModal.querySelector('.close');

    // Auto-generate subject based on response type
    responseType.addEventListener('change', function() {
        const type = this.value;
        const subjects = {
            'acknowledgment': 'Report Acknowledgment - Action Required',
            'follow_up': 'Additional Information Required',
            'resolution': 'Report Resolution Notice',
            'warning': 'Warning Notice',
            'information': 'Information Request Regarding Your Report'
        };
        responseSubject.value = subjects[type] || '';
    });

    // Open respond modal when clicking Respond button
    document.querySelectorAll('.respond-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (this.disabled) return; // do nothing if already responded

            const report = JSON.parse(this.dataset.report);
            const isUserReport = ['harassment','fraud','spam','impersonation','inappropriate_content'].includes(report.type);
            
            respondModalUserInfo.innerHTML = `
                <p><strong>Report ID:</strong> #${report.id}</p>
                <p><strong>Type:</strong> ${escapeHtml(report.type.replace('_', ' '))}</p>
                <p><strong>Submitter:</strong> ${escapeHtml(report.user?.username || 'N/A')} (${report.user?.id || 'N/A'})</p>
                <p><strong>Reported User:</strong> ${escapeHtml(isUserReport && report.reportedUser ? report.reportedUser.username : 'N/A')} (${isUserReport && report.reported_user_id ? report.reported_user_id : 'N/A'})</p>
                <p><strong>Date:</strong> ${new Date(report.created_at).toLocaleDateString()}</p>
            `;
            
            respondModalReportId.value = report.id;
            responseType.value = 'acknowledgment';
            responseSubject.value = 'Report Acknowledgment - Action Required';
            document.getElementById('respondMessage').value = '';
            
            respondModal.style.display = 'block';
        });
    });

    // Close respond modal
    closeRespondModal.addEventListener('click', () => respondModal.style.display = 'none');
    window.addEventListener('click', e => { if (e.target === respondModal) respondModal.style.display = 'none'; });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') respondModal.style.display = 'none'; });

    // Send response via POST
    respondForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const message = document.getElementById('respondMessage').value.trim();
        if (!message) {
            alert('Please enter a response message.');
            return;
        }

        if (!confirm('Are you sure you want to send this response?')) return;

        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const formData = new FormData(this);

        fetch(`/reports/${respondModalReportId.value}/respond`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token
            },
            body: formData
        })
        .then(response => {
            if (response.ok) {
                alert('Response sent successfully!');
                respondModal.style.display = 'none';
                location.reload(); // reload to update button/status
            } else {
                alert('Failed to send response.');
            }
        })
        .catch(err => console.error(err));
    });

    // --- Close Report Modal ---
    const closeReportModal = document.getElementById('closeReportModal');
    const closeModalUserInfo = document.getElementById('closeModalUserInfo');
    const closeModalReportId = document.getElementById('closeModalReportId');
    const closeReportForm = document.getElementById('closeReportForm');
    const closeCloseModal = closeReportModal.querySelector('.close');

    // Open close report modal when clicking Close button
    document.querySelectorAll('.close-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (this.disabled) return; // do nothing if already closed

            const report = JSON.parse(this.dataset.report);
            const isUserReport = ['harassment','fraud','spam','impersonation','inappropriate_content'].includes(report.type);
            
            closeModalUserInfo.innerHTML = `
                <p><strong>Report ID:</strong> #${report.id}</p>
                <p><strong>Type:</strong> ${escapeHtml(report.type.replace('_', ' '))}</p>
                <p><strong>Submitter:</strong> ${escapeHtml(report.user?.username || 'N/A')} (${report.user?.id || 'N/A'})</p>
                <p><strong>Reported User:</strong> ${escapeHtml(isUserReport && report.reportedUser ? report.reportedUser.username : 'N/A')} (${isUserReport && report.reported_user_id ? report.reported_user_id : 'N/A'})</p>
                <p><strong>Date:</strong> ${new Date(report.created_at).toLocaleDateString()}</p>
            `;
            
            closeModalReportId.value = report.id;
            document.getElementById('resolutionType').value = 'resolved';
            document.getElementById('resolutionNotes').value = '';
            
            // Clear checkboxes
            document.querySelectorAll('input[name="actions_taken[]"]').forEach(cb => cb.checked = false);
            document.querySelector('input[name="prevent_reopen"]').checked = true;
            
            closeReportModal.style.display = 'block';
        });
    });

    // Close close report modal
    closeCloseModal.addEventListener('click', () => closeReportModal.style.display = 'none');
    window.addEventListener('click', e => { if (e.target === closeReportModal) closeReportModal.style.display = 'none'; });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeReportModal.style.display = 'none'; });

    // Submit close report form
    closeReportForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!confirm('Are you sure you want to close this report? This action cannot be undone.')) return;

        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const formData = new FormData(this);

        fetch(`/reports/${closeModalReportId.value}/resolve`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token
            },
            body: formData
        })
        .then(response => {
            if (response.ok) {
                alert('Report closed successfully!');
                closeReportModal.style.display = 'none';
                location.reload(); // reload to update button/status
            } else {
                alert('Failed to close report.');
            }
        })
        .catch(err => console.error(err));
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