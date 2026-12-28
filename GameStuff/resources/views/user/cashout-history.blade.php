<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cashout History - GameStuff</title>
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

        .stat-icon.pending {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .stat-icon.approved {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        .stat-icon.completed {
            background: rgba(23, 162, 184, 0.1);
            color: var(--accent);
            border: 1px solid rgba(23, 162, 184, 0.3);
        }

        .stat-icon.rejected {
            background: rgba(217, 83, 79, 0.1);
            color: var(--danger);
            border: 1px solid rgba(217, 83, 79, 0.3);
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
            min-width: 800px; /* Ensure table doesn't get too narrow */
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
            width: 10%;
        }

        .history-table th:nth-child(2),
        .history-table td:nth-child(2) {
            width: 25%;
        }

        .history-table th:nth-child(3),
        .history-table td:nth-child(3) {
            width: 20%;
        }

        .history-table th:nth-child(4),
        .history-table td:nth-child(4) {
            width: 20%;
        }

        .history-table th:nth-child(5),
        .history-table td:nth-child(5) {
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

        /* Cell Styling */
        .gcash-cell .gcash-info {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .gcash-number {
            font-weight: 500;
            color: var(--text);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .gcash-label {
            font-size: 12px;
            color: var(--text-muted);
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

        .status-pending {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
            border-color: rgba(255, 193, 7, 0.3);
        }

        .status-approved {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border-color: rgba(40, 167, 69, 0.3);
        }

        .status-rejected {
            background: rgba(217, 83, 79, 0.1);
            color: var(--danger);
            border-color: rgba(217, 83, 79, 0.3);
        }

        .status-completed {
            background: rgba(23, 162, 184, 0.1);
            color: var(--accent);
            border-color: rgba(23, 162, 184, 0.3);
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

        .history-table.hidden {
    display: none !important;
}

.mobile-cards.hidden {
    display: none !important;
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

        .mobile-card-value.gcash-number {
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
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
        padding: 16px;
        gap: 12px;
    }
            
    .table-container {
        padding: 0 !important;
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
        <x-header />
        <!-- Header Section -->
        <header class="main-header">
            <!-- Centered Title -->
            <div class="header-titles">
                <h1>Cashout History</h1>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Track Your Cashout Requests</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Filter and Toggle Section -->
            <div class="filter-section">
                <!-- Container for the status filter -->
                <div class="filter-container">
                    <div class="filter-group">
                        <label for="filter" class="filter-label">
                            <i class="fas fa-filter"></i> Filter by Status
                        </label>
                        <select name="filter" id="filter" class="filter-select" onchange="filterByStatus(this.value)">
                            <option value="all">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>
                
                <div class="toggle-section">
                    <a href="{{ route('cashout.create') }}" class="nav-btn">
                        <i class="fas fa-plus"></i> New Cashout Request
                    </a>
                </div>
            </div>

            @php
                // Calculate statistics for the current view
                $pendingCashouts = $cashouts->where('status', 'pending');
                $approvedCashouts = $cashouts->where('status', 'approved');
                $rejectedCashouts = $cashouts->where('status', 'rejected');
                $completedCashouts = $cashouts->where('status', 'completed');
                
                $totalPending = $pendingCashouts->sum('amount');
                $totalApproved = $approvedCashouts->sum('amount');
                $totalRejected = $rejectedCashouts->sum('amount');
                $totalCompleted = $completedCashouts->sum('amount');
                $totalRequested = $cashouts->sum('amount');
            @endphp

            @if($cashouts->isEmpty())
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <h3 class="empty-title">No Cashout History</h3>
                    <p class="empty-description">You don't have any cashout requests yet. Make your first cashout to see your history here!</p>
                    @if(auth()->check())
                        <a href="{{ route('cashout.create') }}" class="empty-action-btn">
                            <i class="fas fa-plus"></i> Make First Cashout
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="empty-action-btn">
                            <i class="fas fa-sign-in-alt"></i> Login to Cashout
                        </a>
                    @endif
                </div>
            @else
                <!-- Stats Summary Cards -->
                <div class="stats-summary">
                    <div class="stat-card">
                        <div class="stat-icon pending">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ $pendingCashouts->count() }}</div>
                            <div class="stat-label">Pending Requests</div>
                            <div class="stat-amount">Amount: ₱{{ number_format($totalPending, 2) }}</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon approved">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ $approvedCashouts->count() }}</div>
                            <div class="stat-label">Approved Requests</div>
                            <div class="stat-amount">Amount: ₱{{ number_format($totalApproved, 2) }}</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon completed">
                            <i class="fas fa-check-double"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ $completedCashouts->count() }}</div>
                            <div class="stat-label">Completed Requests</div>
                            <div class="stat-amount">Amount: ₱{{ number_format($totalCompleted, 2) }}</div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon rejected">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-info">
                            <div class="stat-value">{{ $rejectedCashouts->count() }}</div>
                            <div class="stat-label">Rejected Requests</div>
                            <div class="stat-amount">Amount: ₱{{ number_format($totalRejected, 2) }}</div>
                        </div>
                    </div>
                </div>

                <!-- All Cashouts Section -->
                <div id="all-section" class="history-section active">
                    <div class="section-header">
                        <h2 class="section-title">
                            <i class="fas fa-list"></i> All Cashout Requests
                        </h2>
                        <span class="section-count" id="table-count">{{ $cashouts->count() }} requests</span>
                    </div>
                    
                    <div class="table-container">
                        <!-- Empty state for filtered results -->
                        <div id="filter-empty-state" class="filter-empty-state hidden">
                            <div class="filter-empty-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <h3 class="filter-empty-title">No Matching Requests</h3>
                            <p class="filter-empty-description" id="filter-empty-description">
                                No cashout requests match your current filter criteria.
                            </p>
                        </div>

                        <table class="history-table" id="cashout-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>GCash Number</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date Requested</th>
                                </tr>
                            </thead>
                            <tbody id="cashout-table-body">
                            @foreach($cashouts as $cashout)
                                <tr class="history-row" data-status="{{ $cashout->status }}">
                                    <td class="index-cell">
                                        <div class="index-value">{{ $loop->iteration }}</div>
                                    </td>
                                    <td class="gcash-cell">
                                        <div class="gcash-info">
                                            <div class="gcash-number">
                                                <i class="fas fa-mobile-alt"></i>
                                                {{ $cashout->gcash_number }}
                                            </div>
                                            <div class="gcash-label">GCash Account</div>
                                        </div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="amount-value">
                                            <i class="fas fa-peso-sign"></i>
                                            {{ number_format($cashout->amount, 2) }}
                                        </div>
                                        <div class="amount-label">Cashout Amount</div>
                                    </td>
                                    <td class="status-cell">
                                        <span class="status status-{{ $cashout->status }}">
                                            @switch($cashout->status)
                                                @case('pending')
                                                    <i class="fas fa-clock"></i>
                                                    @break
                                                @case('approved')
                                                    <i class="fas fa-check-circle"></i>
                                                    @break
                                                @case('rejected')
                                                    <i class="fas fa-times-circle"></i>
                                                    @break
                                                @case('completed')
                                                    <i class="fas fa-check-double"></i>
                                                    @break
                                                @default
                                                    <i class="fas fa-info-circle"></i>
                                            @endswitch
                                            {{ ucfirst($cashout->status) }}
                                        </span>
                                    </td>
                                    <td class="date-cell">
                                        <div class="date-value">{{ $cashout->created_at->format('M j, Y') }}</div>
                                        <div class="time-value">{{ $cashout->created_at->format('g:i A') }}</div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        
                        <!-- Mobile Card View -->
                        <div class="mobile-cards" id="mobile-cards-container">
                            @foreach($cashouts as $cashout)
                                <div class="mobile-card" data-status="{{ $cashout->status }}">
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Request #</span>
                                        <div class="mobile-card-value">
                                            {{ $loop->iteration }}
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">GCash Number</span>
                                        <div class="mobile-card-value gcash-number">
                                            <i class="fas fa-mobile-alt"></i>
                                            {{ $cashout->gcash_number }}
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Amount</span>
                                        <div class="mobile-card-value">
                                            <div class="amount-value">
                                                <i class="fas fa-peso-sign"></i>
                                                {{ number_format($cashout->amount, 2) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Status</span>
                                        <div class="mobile-card-value">
                                            <span class="status status-{{ $cashout->status }}">
                                                @switch($cashout->status)
                                                    @case('pending')
                                                        <i class="fas fa-clock"></i>
                                                        @break
                                                    @case('approved')
                                                        <i class="fas fa-check-circle"></i>
                                                        @break
                                                    @case('rejected')
                                                        <i class="fas fa-times-circle"></i>
                                                        @break
                                                    @case('completed')
                                                        <i class="fas fa-check-double"></i>
                                                        @break
                                                    @default
                                                        <i class="fas fa-info-circle"></i>
                                                @endswitch
                                                {{ ucfirst($cashout->status) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mobile-card-row">
                                        <span class="mobile-card-label">Date Requested</span>
                                        <div class="mobile-card-value">
                                            <div class="date-value">{{ $cashout->created_at->format('M j, Y') }}</div>
                                            <div class="time-value">{{ $cashout->created_at->format('g:i A') }}</div>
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
function filterByStatus(status) {
    const tableRows = document.querySelectorAll('#cashout-table-body .history-row');
    const mobileCards = document.querySelectorAll('#mobile-cards-container .mobile-card');
    const table = document.getElementById('cashout-table');
    const tableHead = table ? table.querySelector('thead') : null;
    const mobileContainer = document.getElementById('mobile-cards-container');
    const emptyState = document.getElementById('filter-empty-state');
    const emptyDescription = document.getElementById('filter-empty-description');
    let visibleCount = 0;

    // Filter table rows
    tableRows.forEach(row => {
        if (status === 'all' || row.getAttribute('data-status') === status) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    // Filter mobile cards
    mobileCards.forEach(card => {
        if (status === 'all' || card.getAttribute('data-status') === status) {
            card.style.display = '';
            // Don't double count - we already counted table rows
            // visibleCount++; // Remove this line to avoid double counting
        } else {
            card.style.display = 'none';
        }
    });

    // Show/hide empty state
    if (visibleCount === 0) {
        // Hide both table and mobile container completely, show empty state
        if (table) {
            table.style.display = 'none';
            table.classList.add('hidden');
        }
        if (mobileContainer) {
            mobileContainer.style.display = 'none';
            mobileContainer.classList.add('hidden');
        }
        if (emptyState) {
            emptyState.classList.remove('hidden');
            emptyState.style.display = 'flex'; // Ensure it's visible
        }
        
        // Update empty state message based on filter
        const statusNames = {
            'pending': 'pending',
            'approved': 'approved', 
            'rejected': 'rejected',
            'completed': 'completed'
        };
        
        if (emptyDescription) {
            if (status === 'all') {
                emptyDescription.textContent = 'No cashout requests found.';
            } else {
                emptyDescription.textContent = `No ${statusNames[status]} cashout requests found.`;
            }
        }
    } else {
        // Show appropriate view based on screen size, hide empty state
        if (emptyState) {
            emptyState.classList.add('hidden');
            emptyState.style.display = 'none';
        }
        
        // Let CSS handle the display based on media queries
        // Remove any inline display styles and hidden classes
        if (table) {
            table.classList.remove('hidden');
            table.style.display = ''; // Reset to CSS control
        }
        if (mobileContainer) {
            mobileContainer.classList.remove('hidden');
            mobileContainer.style.display = ''; // Reset to CSS control
        }
    }

    // Update the count display
    const countElement = document.getElementById('table-count');
    if (countElement) {
        countElement.textContent = `${visibleCount} request${visibleCount !== 1 ? 's' : ''}`;
    }

    // Update row numbers for table view
    if (status === 'all') {
        tableRows.forEach((row, index) => {
            const indexCell = row.querySelector('.index-value');
            if (indexCell) {
                indexCell.textContent = index + 1;
            }
        });
        
        // Also update mobile card numbers
        mobileCards.forEach((card, index) => {
            const requestNumber = card.querySelector('.mobile-card-row:first-child .mobile-card-value');
            if (requestNumber) {
                requestNumber.textContent = index + 1;
            }
        });
    } else {
        let counter = 1;
        tableRows.forEach(row => {
            if (row.style.display !== 'none') {
                const indexCell = row.querySelector('.index-value');
                if (indexCell) {
                    indexCell.textContent = counter;
                    counter++;
                }
            }
        });
        
        // Update mobile card numbers for filtered view
        let mobileCounter = 1;
        mobileCards.forEach(card => {
            if (card.style.display !== 'none') {
                const requestNumber = card.querySelector('.mobile-card-row:first-child .mobile-card-value');
                if (requestNumber) {
                    requestNumber.textContent = mobileCounter;
                    mobileCounter++;
                }
            }
        });
    }
}
</script>
</body>
</html>