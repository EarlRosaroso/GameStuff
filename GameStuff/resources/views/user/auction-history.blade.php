<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameStuff - Auction History</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 40px;
        }

        /* Filter Section */
        .filter-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            background: var(--card-bg);
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow);
        }

        .filter-form {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .filter-label {
            color: var(--text-light);
            font-weight: 500;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-select {
            background: var(--dark-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 10px 14px;
            color: var(--text);
            font-size: 0.9rem;
            min-width: 180px;
            transition: var(--transition);
            cursor: pointer;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M5.5 7.5L10 12l4.5-4.5' stroke='%23a8a8b3' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            padding-right: 40px;
        }

        .filter-select:hover,
        .filter-select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        /* Toggle Section */
        .toggle-section {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .toggle-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            background: var(--dark-bg);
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

        .toggle-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .toggle-btn.active {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        /* Stats Summary */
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

        /* History Sections */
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

        /* Table Styling - Mobile Responsive */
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

        /* Table Column Widths */
        .history-table th:nth-child(1),
        .history-table td:nth-child(1) {
            width: 28%;
        }

        .history-table th:nth-child(n+2),
        .history-table td:nth-child(n+2) {
            width: 14.4%;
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

        /* Cell Styling */
        .item-cell .item-info {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .item-name {
            font-weight: 500;
            color: var(--text);
            font-size: 14px;
        }

        .item-rarity {
            font-size: 12px;
            color: var(--text-muted);
        }

        .game-badge {
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
        }

        .game-cs2 {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .game-dota2 {
            background: rgba(217, 83, 79, 0.1);
            color: var(--danger);
            border: 1px solid rgba(217, 83, 79, 0.3);
        }

        .price-value {
            font-weight: 600;
            color: var(--accent);
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }

        .price-label {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .user-link {
            color: var(--accent);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: var(--transition);
            font-weight: 500;
        }

        .user-link:hover {
            color: var(--accent-dark);
        }

        .unknown-user {
            color: var(--text-muted);
            font-size: 13px;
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

        /* Status Badge */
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

        .status-cancelled,
        .status-failed {
            background: rgba(217, 83, 79, 0.1);
            color: var(--danger);
            border-color: rgba(217, 83, 79, 0.3);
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

        /* Section Empty State */
        .section-empty-state {
            text-align: center;
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 300px;
        }

        .section-empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
            color: var(--text-muted);
            opacity: 0.5;
        }

        .section-empty-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--text);
        }

        .section-empty-description {
            max-width: 350px;
            line-height: 1.6;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* Filter Empty State */
        .filter-empty-state {
            text-align: center;
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 200px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            width: 100%;
            margin: 0;
        }

        .filter-empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
            color: var(--text-muted);
            opacity: 0.5;
        }

        .filter-empty-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--text);
        }

        .filter-empty-description {
            max-width: 350px;
            line-height: 1.6;
            color: var(--text-muted);
            font-size: 0.9rem;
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

        .mobile-card-value.item-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
        }

        .mobile-card-value.item-rarity {
            font-size: 13px;
            color: var(--text-muted);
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

            .filter-section {
                flex-direction: column;
                align-items: stretch;
                gap: 16px;
            }

            .filter-form {
                width: 100%;
                justify-content: space-between;
            }

            .toggle-section {
                width: 100%;
                justify-content: center;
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

        .filter-container {
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .filter-label {
            color: var(--text-light);
            font-weight: 500;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            margin: 0;
        }

        .filter-select {
            background: var(--dark-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 10px 14px;
            color: var(--text);
            font-size: 0.9rem;
            min-width: 180px;
            transition: var(--transition);
            cursor: pointer;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M5.5 7.5L10 12l4.5-4.5' stroke='%23a8a8b3' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            padding-right: 40px;
            margin: 0;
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

        /* Responsive tweaks for filter group on small screens */
        @media (max-width: 640px) {
            .filter-container {
                padding: 12px 16px;
                justify-content: center;
            }

            .filter-group {
                width: 100%;
                justify-content: center;
                gap: 10px;
            }

            .filter-label {
                justify-content: center;
            }

            .filter-select {
                min-width: 140px;
            }
        }

        @media (max-width: 480px) {
            .filter-container {
                padding: 10px 12px;
            }

            .filter-group {
                width: 100%;
                flex-direction: column;
                align-items: center;
                gap: 8px;
            }

            .filter-select {
                width: 100%;
                max-width: 260px;
                min-width: 0;
            }
        }

        /* New CSS for filtering functionality */
        .history-table.hidden {
            display: none !important;
        }

        .mobile-cards.hidden {
            display: none !important;
        }

        @media (min-width: 641px) {
            .mobile-cards {
                display: none !important;
            }
            
            .history-table {
                display: table !important;
            }
        }

        @media (max-width: 640px) {
            .mobile-cards {
                display: flex !important;
            }
            
            .history-table {
                display: none !important;
            }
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
                <h1>Auction History</h1>
            </div>
            
            <div class="header-subtitle">
                <p class="subtitle">Track Your Auction Transactions</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Filter and Toggle Section -->
            <div class="filter-section">
                <!-- Container for the game filter -->
                <div class="filter-container">
                    <div class="filter-group">
                        <label for="filter" class="filter-label">
                            <i class="fas fa-filter"></i> Filter by Game
                        </label>
                        <select name="filter" id="filter" class="filter-select" onchange="filterByGame(this.value)">
                            <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>All Games</option>
                            <option value="cs2" {{ $filter === 'cs2' ? 'selected' : '' }}>Counter-Strike 2</option>
                            <option value="dota2" {{ $filter === 'dota2' ? 'selected' : '' }}>Dota 2</option>
                        </select>
                    </div>
                </div>
                
                <div class="toggle-section">
                    @if(!$auctiontransactions->isEmpty())
                        <a href="{{ route('user.auction-statistics') }}" class="nav-btn">
                            <i class="fas fa-chart-bar"></i> View Statistics
                        </a>
                    @endif
                    <button class="toggle-btn active" onclick="showSection('purchased')">
                        <i class="fas fa-shopping-cart"></i> Auction Won
                    </button>
                    <button class="toggle-btn" onclick="showSection('sold')">
                        <i class="fas fa-coins"></i> Sold Items
                    </button>
                </div>
            </div>

            @php
                $games = [
                    730 => 'Counter-Strike 2',
                    570 => 'Dota 2',
                ];
                
                // Collection of ALL items purchased by the user (including pending)
                $purchasedItems = $auctiontransactions->where('buyer_id', auth()->id());
                // Collection of ALL items sold by the user (including pending)
                $soldItems = $auctiontransactions->where('seller_id', auth()->id());
                
                // Filtered collection for purchased statistics (Completed only)
                $completedPurchasedItems = $purchasedItems->where('status', 'completed');
                
                // Filtered collection for sales statistics (Completed only) - kept existing logic
                $completedSoldItems = $soldItems->where('status', 'completed');
                
                // --- STATISTICS CALCULATIONS ---
                // Total spent (ONLY COMPLETED transactions)
                $totalSpent = $completedPurchasedItems->sum('price'); 
                // Total earned (ONLY COMPLETED transactions)
                $totalEarned = $completedSoldItems->sum('price'); 
                // Average purchase price (ONLY COMPLETED transactions)
                $avgPurchasePrice = $completedPurchasedItems->avg('price'); 
                // Average sale price (ONLY COMPLETED transactions)
                $avgSalePrice = $completedSoldItems->avg('price'); 
            @endphp

            @if($auctiontransactions->isEmpty())
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <h3 class="empty-title">No Auction History</h3>
                    <p class="empty-description">You don't have any transactions yet. Start trading to see your history here!</p>
                    @if(auth()->check())
                        <a href="{{ route('user.dashboard') }}" class="empty-action-btn">
                            <i class="fas fa-rocket"></i> Start Trading
                        </a>
                    @else
                        <a href="{{ route('guest.dashboard') }}" class="empty-action-btn">
                            <i class="fas fa-eye"></i> Browse Items
                        </a>
                    @endif
                </div>
            @else
                <!-- Stats Summary Cards -->
                <div class="stats-summary">
                    <div class="stat-card">
                        <div class="stat-icon purchased">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ $completedPurchasedItems->count() }}</div>
                            <div class="stat-label">Items Purchased (Completed)</div>
                            <div class="stat-amount">Spent: {{ number_format($totalSpent) }} GSCoins</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon sold">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ $completedSoldItems->count() }}</div>
                            <div class="stat-label">Items Sold (Completed)</div>
                            <div class="stat-amount">Earned: {{ number_format($totalEarned) }} GSCoins</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon average">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ number_format($avgPurchasePrice) }}</div>
                            <div class="stat-label">Avg Purchase</div>
                            <div class="stat-amount">Avg Sale: {{ number_format($avgSalePrice) }}</div>
                        </div>
                    </div>
                </div>

                <!-- Purchased Items Section -->
                <div id="purchased-section" class="history-section active">
                    <div class="section-header">
                        <h2 class="section-title">
                            <i class="fas fa-shopping-cart"></i> Auction Won Items
                        </h2>
                        <span class="section-count" id="purchased-count">{{ $purchasedItems->count() }} total ({{ $completedPurchasedItems->count() }} completed)</span>
                    </div>
                    
                    <div class="table-container">
                        <!-- Empty state for filtered results -->
                        <div id="purchased-filter-empty-state" class="filter-empty-state hidden">
                            <div class="filter-empty-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <h3 class="filter-empty-title">No Matching Items</h3>
                            <p class="filter-empty-description" id="purchased-filter-empty-description">
                                No auction won items match your current filter criteria.
                            </p>
                        </div>

                        @if($purchasedItems->isEmpty())
                            <div class="section-empty-state">
                                <div class="section-empty-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <h3 class="section-empty-title">No Auction Won Items</h3>
                                <p class="section-empty-description">You haven't won any auctions yet. Start bidding to see your purchases here!</p>
                            </div>
                        @else
                        <table class="history-table" id="purchased-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Game</th>
                                    <th>Price</th>
                                    <th>Seller</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="purchased-table-body">
                            @foreach($purchasedItems as $tx)
                                @php $item = $tx->item ?? $tx->auctionItem; @endphp
                                <tr class="history-row" data-game="{{ $item?->appid == 730 ? 'cs2' : ($item?->appid == 570 ? 'dota2' : '') }}">
                                    <td class="item-cell">
                                        <div class="item-info">
                                            <div class="item-name">{{ $item?->name ?? 'Item deleted' }}</div>
                                            @if($item)
                                                <div class="item-rarity">{{ $item->rarity ?? 'Common' }}</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="game-cell">
                                        <span class="game-badge game-{{ $item?->appid == 730 ? 'cs2' : 'dota2' }}">
                                            {{ $games[$item?->appid] ?? 'Unknown Game' }}
                                        </span>
                                    </td>
                                    <td class="price-cell">
                                        <div class="price-value">
                                            <i class="fas fa-coins"></i>
                                            {{ number_format($tx->price ?? 0) }}
                                        </div>
                                        <div class="price-label">GSCoins</div>
                                    </td>
                                    <td class="user-cell">
                                        @if($tx->seller)
                                            <a href="{{ route('profile.public', $tx->seller->username) }}" class="user-link">
                                                <i class="fas fa-user"></i>
                                                {{ $tx->seller->username }}
                                            </a>
                                        @else
                                            <span class="unknown-user">Unknown Seller</span>
                                        @endif
                                    </td>
                                    <td class="date-cell">
                                        <div class="date-value">{{ $tx->created_at?->format('M j, Y') ?? 'Unknown' }}</div>
                                        <div class="time-value">{{ $tx->created_at?->format('g:i A') ?? '' }}</div>
                                    </td>
                                    <td class="status-cell">
                                        <span class="status status-{{ strtolower($tx->status) }}">
                                            <i class="status-icon {{ $tx->status === 'completed' ? 'fas fa-check' : ($tx->status === 'pending' ? 'fas fa-clock' : 'fas fa-times') }}"></i>
                                            {{ ucfirst($tx->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        
                        <!-- Mobile Card View -->
                        <div class="mobile-cards" id="purchased-mobile-cards-container">
                            @foreach($purchasedItems as $tx)
                                @php $item = $tx->item ?? $tx->auctionItem; @endphp
                                <div class="mobile-card" data-game="{{ $item?->appid == 730 ? 'cs2' : ($item?->appid == 570 ? 'dota2' : '') }}">
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Item</span>
                                        <div class="mobile-card-value">
                                            <div class="item-name">{{ $item?->name ?? 'Item deleted' }}</div>
                                            @if($item)
                                                <div class="item-rarity">{{ $item->rarity ?? 'Common' }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Game</span>
                                        <span class="mobile-card-value">
                                            <span class="game-badge game-{{ $item?->appid == 730 ? 'cs2' : 'dota2' }}">
                                                {{ $games[$item?->appid] ?? 'Unknown Game' }}
                                            </span>
                                        </span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Price</span>
                                        <div class="mobile-card-value">
                                            <div class="price-value">
                                                <i class="fas fa-coins"></i>
                                                {{ number_format($tx->price ?? 0) }} GSCoins
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Seller</span>
                                        <div class="mobile-card-value">
                                            @if($tx->seller)
                                                <a href="{{ route('profile.public', $tx->seller->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i>
                                                    {{ $tx->seller->username }}
                                                </a>
                                            @else
                                                <span class="unknown-user">Unknown Seller</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Date</span>
                                        <div class="mobile-card-value">
                                            <div class="date-value">{{ $tx->created_at?->format('M j, Y') ?? 'Unknown' }}</div>
                                            <div class="time-value">{{ $tx->created_at?->format('g:i A') ?? '' }}</div>
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Status</span>
                                        <div class="mobile-card-value">
                                            <span class="status status-{{ strtolower($tx->status) }}">
                                                <i class="status-icon {{ $tx->status === 'completed' ? 'fas fa-check' : ($tx->status === 'pending' ? 'fas fa-clock' : 'fas fa-times') }}"></i>
                                                {{ ucfirst($tx->status) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Sold Items Section -->
                <div id="sold-section" class="history-section">
                    <div class="section-header">
                        <h2 class="section-title">
                            <i class="fas fa-coins"></i> Sold Items
                        </h2>
                        <span class="section-count" id="sold-count">{{ $soldItems->count() }} items ({{ $completedSoldItems->count() }} completed)</span>
                    </div>
                    
                    <div class="table-container">
                        <!-- Empty state for filtered results -->
                        <div id="sold-filter-empty-state" class="filter-empty-state hidden">
                            <div class="filter-empty-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <h3 class="filter-empty-title">No Matching Items</h3>
                            <p class="filter-empty-description" id="sold-filter-empty-description">
                                No sold items match your current filter criteria.
                            </p>
                        </div>

                        <table class="history-table" id="sold-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Game</th>
                                    <th>Price</th>
                                    <th>Buyer</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="sold-table-body">
                            @foreach($soldItems as $tx)
                                @php $item = $tx->item ?? $tx->auctionItem; @endphp
                                <tr class="history-row" data-game="{{ $item?->appid == 730 ? 'cs2' : ($item?->appid == 570 ? 'dota2' : '') }}">
                                    <td class="item-cell">
                                        <div class="item-info">
                                            <div class="item-name">{{ $item?->name ?? 'Item deleted' }}</div>
                                            @if($item)
                                                <div class="item-rarity">{{ $item->rarity ?? 'Common' }}</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="game-cell">
                                        <span class="game-badge game-{{ $item?->appid == 730 ? 'cs2' : 'dota2' }}">
                                            {{ $games[$item?->appid] ?? 'Unknown Game' }}
                                        </span>
                                    </td>
                                    <td class="price-cell">
                                        <div class="price-value">
                                            <i class="fas fa-coins"></i>
                                            {{ number_format($tx->price ?? 0) }}
                                        </div>
                                        <div class="price-label">GSCoins</div>
                                    </td>
                                    <td class="user-cell">
                                        @if($tx->buyer)
                                            <a href="{{ route('profile.public', $tx->buyer->username) }}" class="user-link">
                                                <i class="fas fa-user"></i>
                                                {{ $tx->buyer->username }}
                                            </a>
                                        @else
                                            <span class="unknown-user">Unknown Buyer</span>
                                        @endif
                                    </td>
                                    <td class="date-cell">
                                        <div class="date-value">{{ $tx->created_at?->format('M j, Y') ?? 'Unknown' }}</div>
                                        <div class="time-value">{{ $tx->created_at?->format('g:i A') ?? '' }}</div>
                                    </td>
                                    <td class="status-cell">
                                        <span class="status status-{{ strtolower($tx->status) }}">
                                            <i class="status-icon {{ $tx->status === 'completed' ? 'fas fa-check' : ($tx->status === 'pending' ? 'fas fa-clock' : 'fas fa-times') }}"></i>
                                            {{ ucfirst($tx->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        
                        <!-- Mobile Card View -->
                        <div class="mobile-cards" id="sold-mobile-cards-container">
                            @foreach($soldItems as $tx)
                                @php $item = $tx->item ?? $tx->auctionItem; @endphp
                                <div class="mobile-card" data-game="{{ $item?->appid == 730 ? 'cs2' : ($item?->appid == 570 ? 'dota2' : '') }}">
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Item</span>
                                        <div class="mobile-card-value">
                                            <div class="item-name">{{ $item?->name ?? 'Item deleted' }}</div>
                                            @if($item)
                                                <div class="item-rarity">{{ $item->rarity ?? 'Common' }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Game</span>
                                        <span class="mobile-card-value">
                                            <span class="game-badge game-{{ $item?->appid == 730 ? 'cs2' : 'dota2' }}">
                                                {{ $games[$item?->appid] ?? 'Unknown Game' }}
                                            </span>
                                        </span>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Price</span>
                                        <div class="mobile-card-value">
                                            <div class="price-value">
                                                <i class="fas fa-coins"></i>
                                                {{ number_format($tx->price ?? 0) }} GSCoins
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Buyer</span>
                                        <div class="mobile-card-value">
                                            @if($tx->buyer)
                                                <a href="{{ route('profile.public', $tx->buyer->username) }}" class="user-link">
                                                    <i class="fas fa-user"></i>
                                                    {{ $tx->buyer->username }}
                                                </a>
                                            @else
                                                <span class="unknown-user">Unknown Buyer</span>
                                                @endif
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Date</span>
                                        <div class="mobile-card-value">
                                            <div class="date-value">{{ $tx->created_at?->format('M j, Y') ?? 'Unknown' }}</div>
                                            <div class="time-value">{{ $tx->created_at?->format('g:i A') ?? '' }}</div>
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Status</span>
                                        <div class="mobile-card-value">
                                            <span class="status status-{{ strtolower($tx->status) }}">
                                                <i class="status-icon {{ $tx->status === 'completed' ? 'fas fa-check' : ($tx->status === 'pending' ? 'fas fa-clock' : 'fas fa-times') }}"></i>
                                                {{ ucfirst($tx->status) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
        </main>
    </div>

    <script>
        function showSection(type) {
            // Hide all sections
            document.querySelectorAll('.history-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.toggle-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected section and activate button
            document.getElementById(type + '-section').classList.add('active');
            event.currentTarget.classList.add('active');
            
            // Apply current filter to the newly shown section
            const currentFilter = document.getElementById('filter').value;
            filterByGame(currentFilter);
        }

        function filterByGame(game) {
            // Get all table rows and mobile cards for both sections
            const purchasedRows = document.querySelectorAll('#purchased-table-body .history-row');
            const soldRows = document.querySelectorAll('#sold-table-body .history-row');
            const purchasedMobileCards = document.querySelectorAll('#purchased-mobile-cards-container .mobile-card');
            const soldMobileCards = document.querySelectorAll('#sold-mobile-cards-container .mobile-card');
            
            // Get table and mobile containers
            const purchasedTable = document.getElementById('purchased-table');
            const soldTable = document.getElementById('sold-table');
            const purchasedMobileContainer = document.getElementById('purchased-mobile-cards-container');
            const soldMobileContainer = document.getElementById('sold-mobile-cards-container');
            
            // Get empty states
            const purchasedEmptyState = document.getElementById('purchased-filter-empty-state');
            const soldEmptyState = document.getElementById('sold-filter-empty-state');
            const purchasedEmptyDescription = document.getElementById('purchased-filter-empty-description');
            const soldEmptyDescription = document.getElementById('sold-filter-empty-description');
            
            let purchasedVisibleCount = 0;
            let soldVisibleCount = 0;

            // Filter purchased table rows
            purchasedRows.forEach(row => {
                if (game === 'all' || row.getAttribute('data-game') === game) {
                    row.style.display = '';
                    purchasedVisibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Filter sold table rows
            soldRows.forEach(row => {
                if (game === 'all' || row.getAttribute('data-game') === game) {
                    row.style.display = '';
                    soldVisibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Filter purchased mobile cards
            purchasedMobileCards.forEach(card => {
                if (game === 'all' || card.getAttribute('data-game') === game) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });

            // Filter sold mobile cards
            soldMobileCards.forEach(card => {
                if (game === 'all' || card.getAttribute('data-game') === game) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });

            // Handle purchased section empty state
            if (purchasedVisibleCount === 0) {
                // Hide both table and mobile container completely, show empty state
                if (purchasedTable) {
                    purchasedTable.style.display = 'none';
                    purchasedTable.classList.add('hidden');
                }
                if (purchasedMobileContainer) {
                    purchasedMobileContainer.style.display = 'none';
                    purchasedMobileContainer.classList.add('hidden');
                }
                if (purchasedEmptyState) {
                    purchasedEmptyState.classList.remove('hidden');
                    purchasedEmptyState.style.display = 'flex'; // Ensure it's visible
                }
                
                // Update empty state message based on filter
                if (purchasedEmptyDescription) {
                    if (game === 'all') {
                        purchasedEmptyDescription.textContent = 'No auction won items found.';
                    } else {
                        const gameName = game === 'cs2' ? 'Counter-Strike 2' : 'Dota 2';
                        purchasedEmptyDescription.textContent = `No auction won ${gameName} items found.`;
                    }
                }
            } else {
                // Show appropriate view based on screen size, hide empty state
                if (purchasedEmptyState) {
                    purchasedEmptyState.classList.add('hidden');
                    purchasedEmptyState.style.display = 'none';
                }
                
                // Let CSS handle the display based on media queries
                // Remove any inline display styles and hidden classes
                if (purchasedTable) {
                    purchasedTable.classList.remove('hidden');
                    purchasedTable.style.display = ''; // Reset to CSS control
                }
                if (purchasedMobileContainer) {
                    purchasedMobileContainer.classList.remove('hidden');
                    purchasedMobileContainer.style.display = ''; // Reset to CSS control
                }
            }

            // Handle sold section empty state
            if (soldVisibleCount === 0) {
                // Hide both table and mobile container completely, show empty state
                if (soldTable) {
                    soldTable.style.display = 'none';
                    soldTable.classList.add('hidden');
                }
                if (soldMobileContainer) {
                    soldMobileContainer.style.display = 'none';
                    soldMobileContainer.classList.add('hidden');
                }
                if (soldEmptyState) {
                    soldEmptyState.classList.remove('hidden');
                    soldEmptyState.style.display = 'flex'; // Ensure it's visible
                }
                
                // Update empty state message based on filter
                if (soldEmptyDescription) {
                    if (game === 'all') {
                        soldEmptyDescription.textContent = 'No sold items found.';
                    } else {
                        const gameName = game === 'cs2' ? 'Counter-Strike 2' : 'Dota 2';
                        soldEmptyDescription.textContent = `No sold ${gameName} items found.`;
                    }
                }
            } else {
                // Show appropriate view based on screen size, hide empty state
                if (soldEmptyState) {
                    soldEmptyState.classList.add('hidden');
                    soldEmptyState.style.display = 'none';
                }
                
                // Let CSS handle the display based on media queries
                // Remove any inline display styles and hidden classes
                if (soldTable) {
                    soldTable.classList.remove('hidden');
                    soldTable.style.display = ''; // Reset to CSS control
                }
                if (soldMobileContainer) {
                    soldMobileContainer.classList.remove('hidden');
                    soldMobileContainer.style.display = ''; // Reset to CSS control
                }
            }

            // Update the count displays
            const purchasedCountElement = document.getElementById('purchased-count');
            const soldCountElement = document.getElementById('sold-count');
            
            if (purchasedCountElement) {
                purchasedCountElement.textContent = `${purchasedVisibleCount} total (${getCompletedCount(purchasedRows, game)} completed)`;
            }
            
            if (soldCountElement) {
                soldCountElement.textContent = `${soldVisibleCount} items (${getCompletedCount(soldRows, game)} completed)`;
            }
        }

        function getCompletedCount(rows, game) {
            let completedCount = 0;
            rows.forEach(row => {
                if ((game === 'all' || row.getAttribute('data-game') === game) && row.style.display !== 'none') {
                    const statusElement = row.querySelector('.status');
                    if (statusElement && statusElement.classList.contains('status-completed')) {
                        completedCount++;
                    }
                }
            });
            return completedCount;
        }

        // Add hover effects and animations
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.history-row');
            rows.forEach(row => {
                row.style.transition = 'transform 0.3s ease';
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });

            // Initialize filtering on page load
            const initialFilter = document.getElementById('filter').value;
            filterByGame(initialFilter);
            
            // Add click event for mobile cards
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