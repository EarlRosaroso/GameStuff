<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Steam Inventory - GameStuff</title>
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
            gap: 12px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            justify-content: center;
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

        /* Controls Section - REMOVED BACKGROUND CONTAINER */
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
            font-size: 1.1rem;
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

        /* Trade Ban Warning */
        .trade-ban-warning {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: var(--radius);
            color: var(--warning);
            margin-top: 20px;
        }

        .trade-ban-warning i {
            font-size: 1.2rem;
        }

        .warning-content {
            flex: 1;
        }

        .warning-content strong {
            display: block;
            margin-bottom: 4px;
        }

        /* Inventory Container */
        .inventory-container {
            background: rgba(42, 39, 48, 0.3);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 20px;
            margin-bottom: 40px;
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
        }

        .list-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: var(--radius);
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.9rem;
            width: 100%;
            border: none;
            cursor: pointer;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
            margin-top: auto;
        }

        .list-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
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

        .empty-inventory {
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 50vh;
            padding: 24px 20px;
            gap: 16px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
        }

        /* Reset child margins so flex centering is exact and symmetric */
        .empty-inventory i,
        .empty-inventory h2,
        .empty-inventory p {
            margin: 0;
        }

        .empty-inventory i {
            font-size: 5rem;
            color: var(--text-muted);
            opacity: 0.5;
        }

        .empty-inventory h2 {
            font-family: 'Torus', sans-serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--text);
        }

        .empty-inventory p {
            color: var(--text-muted);
            font-size: 1.05rem;
            line-height: 1.6;
            max-width: 520px;
            text-align: center;
        }

        .empty-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .empty-actions .btn {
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

        .empty-actions .btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        /* Pagination */
        .pagination-section {
            margin-top: 40px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
        }

        .pagination-info {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .pagination-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 600;
        }

        .pagination-btn:hover:not(.disabled):not(.active) {
            background: var(--card-bg-light);
            border-color: var(--primary);
        }

        .pagination-btn.active {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
        }

        .pagination-btn.disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .search-info {
            font-size: 0.9em;
            color: var(--text-muted);
            margin-left: 8px;
            font-style: italic;
        }

        /* Loading State */
        .loading-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 80px 20px;
            text-align: center;
            color: var(--text-muted);
        }

        .loading-state i {
            font-size: 3rem;
            margin-bottom: 16px;
            color: var(--accent);
        }

        .loading-state .fa-spinner {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Error State */
        .error-message {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            background: rgba(217, 85, 79, 0.1);
            border: 1px solid rgba(217, 85, 79, 0.3);
            border-radius: var(--radius);
            color: var(--danger);
            margin-bottom: 30px;
        }

        .error-message i {
            font-size: 1.2rem;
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
            min-width: 100px;
        }

        .detail-value {
            color: var(--text);
            flex: 1;
        }

        /* Listing Options */
        .listing-options {
            margin-bottom: 24px;
        }

        .listing-options h4 {
            margin-bottom: 16px;
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .option-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .option-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            padding: 20px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            border: none;
            color: inherit;
        }

        .option-btn:hover {
            transform: translateY(-3px);
            border-color: var(--primary);
        }

        .option-btn.marketplace:hover {
            background: rgba(196, 43, 72, 0.1);
        }

        .option-btn.auction:hover {
            background: rgba(255, 193, 7, 0.1);
        }

        .option-btn i {
            font-size: 1.5rem;
        }

        .option-btn.marketplace i {
            color: var(--primary);
        }

        .option-btn.auction i {
            color: var(--warning);
        }

        .option-btn span {
            font-weight: 600;
            color: var(--text-light);
        }

        .option-btn small {
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        /* Forms */
        .listing-form {
            margin-top: 20px;
        }

        .listing-form h4 {
            margin-bottom: 20px;
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-light);
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .form-actions .btn {
            flex: 1;
            justify-content: center;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 24px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .form-actions .btn.primary {
            background: var(--accent);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .form-actions .btn.primary:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .form-actions .btn.secondary {
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .form-actions .btn.secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* Trade Modals */
        .trade-modal,
        .success-modal,
        .error-modal {
            text-align: center;
            max-width: 400px;
        }

        .modal-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .trade-modal .modal-icon {
            color: var(--warning);
        }

        .success-modal .modal-icon {
            color: var(--success);
        }

        .error-modal .modal-icon {
            color: var(--danger);
        }

        .warning-text {
            color: var(--warning);
            font-weight: 500;
            margin-top: 10px;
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

            .option-buttons {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .game-tabs {
                flex-direction: column;
                align-items: stretch;
            }

            .tab-btn {
                justify-content: center;
            }

            .empty-inventory {
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                min-height: 30vh;
                padding: 20px 16px;
            }

            .empty-inventory i {
                font-size: 4rem;
            }

            .empty-inventory h2 {
                font-size: 1.6rem;
            }

            .empty-actions {
                flex-direction: column;
                max-width: 200px;
            }

            .empty-actions .btn {
                width: 100%;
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

    <x-left-navigation />
    <div class="container">
        <!-- Header Section -->
        <x-header />
        <!-- Header with Integrated Navigation -->
        <header class="main-header">
            <div class="header-content">

                <!-- Centered Title -->
                <div class="header-titles">
                    <h1>Steam Inventory</h1>
                </div>
            </div>
            
            <!-- Subtitle placed lower in the header -->
            <div class="header-subtitle">
                <p class="subtitle">Only tradable items are shown. Non-tradable items are hidden.</p>
            </div>
            <div class="header-subtitle">
                <p class="subtitle">Please note that our bots are identified by names of GSMarket or GSAuction # .</p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content">
            <div id="inventoryContent">
                @if($errors->any())
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i>
                        {{ $errors->first() }}
                    </div>
                @elseif(count($csItems) > 0 || count($dotaItems) > 0)
                    @php
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($totalPages, $startPage + 4);
                        if ($endPage - $startPage < 4 && $startPage > 1) {
                            $startPage = max(1, $endPage - 4);
                        }
                    @endphp

                    <!-- Game Filter Tabs -->
                    <nav class="game-tabs">
                        <a href="?game=all&page=1{{ $searchTerm ? '&search=' . urlencode($searchTerm) : '' }}" 
                           class="tab-btn {{ $selectedGame === 'all' ? 'active' : '' }}">
                            <i class="fas fa-th-large"></i> All Games
                        </a>
                        <a href="?game=730&page=1{{ $searchTerm ? '&search=' . urlencode($searchTerm) : '' }}" 
                           class="tab-btn {{ $selectedGame === '730' ? 'active' : '' }}">
                            <i class="fas fa-crosshairs"></i> CS2
                        </a>
                        <a href="?game=570&page=1{{ $searchTerm ? '&search=' . urlencode($searchTerm) : '' }}" 
                           class="tab-btn {{ $selectedGame === '570' ? 'active' : '' }}">
                            <i class="fas fa-shield-alt"></i> Dota 2
                        </a>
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
                                               value="{{ $searchTerm }}">
                                        <button type="button" id="clearSearch" 
                                                class="clear-search-btn {{ $searchTerm ? '' : 'hidden' }}">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <input type="hidden" name="game" value="{{ $selectedGame }}">
                                        <input type="hidden" name="page" value="1">
                                    </div>
                                </form>
                            </div>

                            <!-- Total Items -->
                            <div class="total-items-container">
                                <div class="total-items-badge">
                                    <i class="fas fa-box-open"></i>
                                    <span class="total-count">{{ $totalItems }}</span>
                                    <span class="total-label">items</span>
                                    @if($searchTerm)
                                        <span class="search-indicator">"{{ $searchTerm }}"</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Trade Ban Warning -->
                        @if(auth()->user()->trade_disabled)
                            <div class="trade-ban-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <div class="warning-content">
                                    <strong>You are trade banned.</strong>
                                    @if(auth()->user()->trade_ban_reason)
                                        Reason: {{ auth()->user()->trade_ban_reason }}
                                    @endif
                                    @if(auth()->user()->trade_ban_ends_at)
                                        Ends: {{ \Carbon\Carbon::parse(auth()->user()->trade_ban_ends_at)->format('M d, Y H:i') }}
                                    @endif
                                </div>
                            </div>
                        @endif
                    </section>

                    <!-- Inventory Grid -->
                    <section class="inventory-container" data-trade-disabled="{{ auth()->user()->trade_disabled }}">
                        @if(count($paginatedItems) > 0)
                            <div class="inventory-grid" id="inventoryGrid">
                                @foreach($paginatedItems as $item)
                                    @php
                                        $iconUrl = 'https://steamcommunity-a.akamaihd.net/economy/image/' . $item['icon_url'] . '/100x100';
                                        $meta = is_array($item['raw_metadata'])
                                            ? $item['raw_metadata']
                                            : (json_decode($item['raw_metadata'] ?? '{}', true) ?? []);

                                        $itemPayload = [
                                            'name' => $item['name'],
                                            'imgUrl' => $iconUrl,
                                            'game' => $item['game'],
                                            'rarity' => $item['rarity'],
                                            'tags' => collect($meta['tags'] ?? [])->pluck('localized_tag_name')->implode(', '),
                                            'lore' => collect($meta['descriptions'] ?? [])->pluck('value')->implode(' '),
                                            'assetId' => $item['assetid'],
                                            'classid' => $item['classid'],
                                            'instanceid' => $item['instanceid'],
                                            'iconUrl' => $item['icon_url'],
                                            'appid' => $item['appid'],
                                            'contextid' => 2,
                                            'raw_metadata' => $item['raw_metadata'],
                                        ];
                                    @endphp
                                    <article class="item-card" 
                                             data-item-name="{{ strtolower($item['name']) }}" 
                                             data-item-game="{{ strtolower($item['game']) }}" 
                                             data-item-payload='@json($itemPayload)'>
                                        <img src="{{ $iconUrl }}" alt="{{ $item['name'] }}" 
                                             class="item-image" 
                                             onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><rect width=\'100\' height=\'100\' fill=\'%23181818\'/><text x=\'50\' y=\'55\' font-family=\'Arial\' font-size=\'10\' fill=\'%23999\' text-anchor=\'middle\'>No Image</text></svg>'">
                                        <h3 class="item-name">{{ $item['name'] }}</h3>
                                        <span class="item-game">{{ $item['game'] }}</span>
                                        <button class="list-btn" onclick="openModalFromButton(this)">
                                            <i class="fas fa-store"></i> List Item
                                        </button>
                                    </article>
                                @endforeach
                            </div>

                            <!-- No Search Results -->
                            <div id="noSearchResults" class="empty-state hidden">
                                <i class="fas fa-search"></i>
                                <h3>No items found</h3>
                                <p>No items match your search criteria. Try different keywords.</p>
                            </div>

                            <!-- Pagination -->
                            @if($totalPages > 1)
                                <footer class="pagination-section">
                                    <div class="pagination">
                                        @if($currentPage > 1)
                                            <a href="?page={{ $currentPage - 1 }}&game={{ $selectedGame }}{{ $searchTerm ? '&search=' . urlencode($searchTerm) : '' }}" 
                                               class="pagination-btn">
                                                <i class="fas fa-chevron-left"></i>
                                            </a>
                                        @else
                                            <span class="pagination-btn disabled">
                                                <i class="fas fa-chevron-left"></i>
                                            </span>
                                        @endif

                                        @for($i = $startPage; $i <= $endPage; $i++)
                                            @if($i == $currentPage)
                                                <span class="pagination-btn active">{{ $i }}</span>
                                            @else
                                                <a href="?page={{ $i }}&game={{ $selectedGame }}{{ $searchTerm ? '&search=' . urlencode($searchTerm) : '' }}" 
                                                   class="pagination-btn">{{ $i }}</a>
                                            @endif
                                        @endfor

                                        @if($currentPage < $totalPages)
                                            <a href="?page={{ $currentPage + 1 }}&game={{ $selectedGame }}{{ $searchTerm ? '&search=' . urlencode($searchTerm) : '' }}" 
                                               class="pagination-btn">
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        @else
                                            <span class="pagination-btn disabled">
                                                <i class="fas fa-chevron-right"></i>
                                            </span>
                                        @endif
                                    </div>

                                    <div class="pagination-info">
                                        Page {{ $currentPage }} of {{ $totalPages }}
                                        @if($searchTerm)
                                            <span class="search-info">(search results)</span>
                                        @endif
                                    </div>
                                </footer>
                            @endif
                        @else
                            <div class="empty-state">
                                <i class="fas fa-box-open"></i>
                                <h3>No items found</h3>
                                <p>No tradable items available for the selected game.</p>
                            </div>
                        @endif
                    </section>
                @else
                    <!-- Empty Inventory State -->
                    <section class="empty-inventory">
                        <i class="fas fa-box-open"></i>
                        <h2>No Inventory Found</h2>
                        <p>We couldn't find any Steam inventory items. Please enable public inventory on your Steam account or Steam is down.</p>
                        <div class="empty-actions">
                            <button class="btn primary" onclick="location.reload()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                    </section>
                @endif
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
                    <span class="detail-label">Rarity:</span>
                    <span class="detail-value" id="modalRarity"></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Asset ID:</span>
                    <span class="detail-value" id="modalAssetId"></span>
                </div>
            </div>

            <!-- Listing Choice Buttons -->
            <div id="listingChoice" class="listing-options">
                <h4>List this item:</h4>
                <div class="option-buttons">
                    <button class="option-btn marketplace" onclick="showMarketplaceForm()">
                        <i class="fas fa-store"></i>
                        <span>Marketplace</span>
                        <small>Fixed Price</small>
                    </button>
                    <button class="option-btn auction" onclick="showAuctionForm()">
                        <i class="fas fa-gavel"></i>
                        <span>Auction</span>
                        <small>Bidding</small>
                    </button>
                </div>
            </div>

            <!-- Marketplace Form -->
            <div id="marketplaceForm" class="listing-form hidden">
                <h4>List in Marketplace</h4>
                <form id="marketplaceFormElement" method="POST" action="{{ route('steam.items.store') }}">
                    @csrf
                    <input type="hidden" name="steam_asset_id" id="modalSteamAssetId" />
                    <input type="hidden" name="classid" id="modalClassid" />
                    <input type="hidden" name="instanceid" id="modalInstanceid" />
                    <input type="hidden" name="name" id="modalMarketName" />
                    <input type="hidden" name="icon_url" id="modalIconUrl" />
                    <input type="hidden" name="appid" id="modalAppId" />
                    <input type="hidden" name="contextid" id="modalContextId" />
                    <input type="hidden" name="raw_metadata" id="modalRawMetadataInput" />
                    <input type="hidden" name="rarity" id="modalRarityInput" />
                    <input type="hidden" id="modalLoreInput" name="lore">
                    <input type="hidden" id="modalTagsInput" name="tags">
                    <input type="hidden" name="steam_id" value="{{ auth()->user()->steam_id }}" />

                    <div class="form-group">
                        <label for="modalPrice">Price (GSCoins)</label>
                        <input type="number" name="price" id="modalPrice" required min="1" step="1" placeholder="Enter price in coins" />
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn primary">
                            <i class="fas fa-check"></i> Confirm Listing
                        </button>
                        <button type="button" class="btn secondary" onclick="showListingOptions()">
                            <i class="fas fa-arrow-left"></i> Back
                        </button>
                    </div>
                </form>
            </div>

            <!-- Auction Form -->
            <div id="auctionForm" class="listing-form hidden">
                <h4>List as Auction</h4>
                <form id="auctionFormElement" method="POST" action="{{ route('auction.items.store') }}">
                    @csrf
                    <input type="hidden" name="steam_asset_id" id="auctionSteamAssetId" />
                    <input type="hidden" name="classid" id="auctionClassid" />
                    <input type="hidden" name="instanceid" id="auctionInstanceid" />
                    <input type="hidden" name="name" id="auctionName" />
                    <input type="hidden" name="icon_url" id="auctionIconUrl" />
                    <input type="hidden" name="appid" id="auctionAppId" />
                    <input type="hidden" name="contextid" id="auctionContextId" />
                    <input type="hidden" name="raw_metadata" id="auctionRawMetadataInput" />
                    <input type="hidden" name="rarity" id="auctionRarityInput" />
                    <input type="hidden" id="auctionLoreInput" name="lore">
                    <input type="hidden" id="auctionTagsInput" name="tags">
                    <input type="hidden" name="steam_id" value="{{ auth()->user()->steam_id }}" />

                    <div class="form-group">
                        <label for="startingBid">Starting Bid (GSCoins)</label>
                        <input type="number" name="starting_bid" id="startingBid" required min="1" step="1" placeholder="Minimum starting bid" />
                    </div>
                    <div class="form-group">
                        <label for="buyoutPrice">Buyout Price (Optional)</label>
                        <input type="number" name="buyout_price" id="buyoutPrice" min="1" step="1" placeholder="Instant buyout price" />
                    </div>
                    <div class="form-group">
                        <label for="endTime">Auction End Time: Time now + 8 days</label>
                        <input type="datetime-local" name="end_time" id="endTime" required />
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn primary">
                            <i class="fas fa-gavel"></i> Start Auction
                        </button>
                        <button type="button" class="btn secondary" onclick="showListingOptions()">
                            <i class="fas fa-arrow-left"></i> Back
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Trade Modals -->
    <div id="tradeConfirmModal" class="modal hidden">
        <div class="modal-content trade-modal">
            <div class="modal-icon">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <h3>Confirm Your Trade</h3>
            <p>Please check your Steam client and authenticator app to confirm the trade offer.</p>
            <p class="warning-text">Do not exit this page until the trade is completed.</p>
        </div>
    </div>

    <div id="tradeAcceptedModal" class="modal hidden">
        <div class="modal-content success-modal">
            <div class="modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3>Trade Accepted</h3>
            <p>Your item has been successfully listed and traded to our bot.</p>
            <button class="btn primary" onclick="closeTradeAcceptedModal()">
                <i class="fas fa-check"></i> OK
            </button>
        </div>
    </div>

    <div id="tradeRejectedModal" class="modal hidden">
        <div class="modal-content error-modal">
            <div class="modal-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <h3>Trade Declined</h3>
            <p>You declined our trade offer. You can retry listing in <span id="retryCountdown">30</span> seconds.</p>
            <button id="retryListingButton" class="btn primary" disabled>
                <i class="fas fa-redo"></i> Retry Listing
            </button>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // All the JavaScript code from the original page remains exactly the same
        // Only the CSS has been updated to match the theme design
        // The JavaScript functionality is preserved completely
        
        // ------------------- GLOBAL FUNCTIONS ------------------- //
        // Function to load a page via AJAX
        function loadPage(url) {
            console.log('loadPage called with URL:', url);
            
            // Show loading state
            const inventoryContent = document.getElementById('inventoryContent');
            if (!inventoryContent) {
                console.error('inventoryContent element not found!');
                window.location.href = url; // Fallback to full page load
                return;
            }
            
            const originalContent = inventoryContent.innerHTML;
            inventoryContent.innerHTML = '<div class="loading-state"><i class="fas fa-spinner fa-spin"></i> Loading inventory...</div>';
            
            // Update URL in browser without reloading
            window.history.pushState({}, '', url);
            
            // Fetch the new page content
            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html, application/xhtml+xml'
                }
            })
            .then(response => {
                console.log('Fetch response status:', response.status);
                
                // Check content type to determine if it's JSON or HTML
                const contentType = response.headers.get('content-type');
                console.log('Content-Type:', contentType);
                
                if (!response.ok) {
                    throw new Error(`Network response was not ok: ${response.status}`);
                }
                
                if (contentType && contentType.includes('application/json')) {
                    return response.json().then(data => {
                        console.log('Received JSON response:', data);
                        return data.html || data.content || data; // Handle different JSON structures
                    });
                } else {
                    return response.text();
                }
            })
            .then(content => {
                console.log('Processed content:', typeof content, content);
                
                // Handle both HTML string and JSON object
                let htmlContent = content;
                if (typeof content === 'object' && content.html) {
                    htmlContent = content.html;
                }
                
                if (!htmlContent || htmlContent.trim() === '') {
                    throw new Error('Empty response received from server');
                }
                
                // Check if this is a full page or just the inventory content
                if (htmlContent.includes('id="inventoryContent"')) {
                    // It's a full page - extract just the inventory content
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(htmlContent, 'text/html');
                    const newContent = doc.getElementById('inventoryContent');
                    
                    if (newContent) {
                        console.log('Successfully found new content in full page');
                        inventoryContent.innerHTML = newContent.innerHTML;
                    } else {
                        console.error('Could not find inventory content in full page response');
                        throw new Error('Could not find inventory content in response');
                    }
                } else if (htmlContent.includes('inventory-grid') || htmlContent.includes('item-card')) {
                    // It's already just the inventory content fragment
                    console.log('Received inventory content fragment');
                    inventoryContent.innerHTML = htmlContent;
                } else {
                    // It might be a JSON response with HTML content
                    console.log('Assuming content is HTML fragment');
                    inventoryContent.innerHTML = htmlContent;
                }
                
                // Reinitialize ALL functionality
                initializeSearch();
                initializePagination();
                initializeModals();
                
                // Scroll to top of inventory section
                inventoryContent.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                console.log('Page loaded successfully via AJAX');
            })
            .catch(error => {
                console.error('Error loading page:', error);
                // Restore original content and show error
                inventoryContent.innerHTML = originalContent;
                
                // Show error message at the top
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle"></i>
                    Failed to load inventory: ${escapeHtml(error.message)}.
                    <a href="${escapeHtml(url)}" style="color: var(--primary); text-decoration: underline;">Click here to reload the page</a>
                `;
                inventoryContent.prepend(errorDiv);
            });
        }

        // ------------------- SEARCH FUNCTIONALITY ------------------- //
        function initializeSearch() {
            const searchForm = document.getElementById('searchForm');
            const searchInput = document.getElementById('inventorySearch');
            const clearSearchBtn = document.getElementById('clearSearch');

            console.log('initializeSearch called - elements found:', {
                searchForm: !!searchForm,
                searchInput: !!searchInput,
                clearSearchBtn: !!clearSearchBtn
            });

            if (searchForm && searchInput && clearSearchBtn) {
                // Remove the input event listener that triggers search on typing
                // Only search on Enter key or form submission
                
                // Show/hide clear button based on input
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.trim();
                    console.log('Search input changed:', searchTerm);
                    
                    // Show/hide clear button
                    if (searchTerm.length > 0) {
                        clearSearchBtn.classList.remove('hidden');
                    } else {
                        clearSearchBtn.classList.add('hidden');
                    }
                });

                // Search on Enter key
                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        console.log('Enter key pressed - submitting search');
                        e.preventDefault(); // Prevent default form submission
                        searchForm.querySelector('input[name="page"]').value = '1';
                        submitSearchForm();
                    } else if (e.key === 'Escape') {
                        console.log('Escape key pressed - clearing search');
                        searchInput.value = '';
                        clearSearchBtn.classList.add('hidden');
                        
                        // If there's an existing search term, clear it
                        const url = new URL(window.location.href);
                        if (url.searchParams.has('search')) {
                            url.searchParams.delete('search');
                            url.searchParams.set('page', '1');
                            window.location.href = url.toString();
                        }
                    }
                });

                // Clear search - SIMPLE FIXED VERSION
                clearSearchBtn.addEventListener('click', function() {
                    console.log('X button clicked - clearing search');
                    searchInput.value = '';
                    clearSearchBtn.classList.add('hidden');
                    
                    // Force a full page reload to clear search
                    const url = new URL(window.location.href);
                    url.searchParams.delete('search');
                    url.searchParams.set('page', '1');
                    window.location.href = url.toString();
                });

                // Prevent form submission on regular submit (we use Enter key or AJAX)
                searchForm.addEventListener('submit', function(e) {
                    console.log('Form submit prevented - using Enter key instead');
                    e.preventDefault();
                });
            }
        }

        // Function to submit search form via AJAX
        function submitSearchForm() {
            console.log('submitSearchForm called');
            const searchForm = document.getElementById('searchForm');
            
            if (!searchForm) {
                console.error('Search form not found!');
                return;
            }
            
            const formData = new FormData(searchForm);
            const url = new URL(searchForm.action);
            const params = new URLSearchParams(formData);
            
            // Build the URL with all parameters
            const fullUrl = url.toString() + '?' + params.toString();
            
            console.log('Submitting search form to:', fullUrl);
            
            // Load the page with search parameters
            loadPage(fullUrl);
        }

        // Global function to clear search
        window.clearSearch = function() {
            console.log('clearSearch called');
            const searchInput = document.getElementById('inventorySearch');
            const clearSearchBtn = document.getElementById('clearSearch');
            
            if (searchInput && clearSearchBtn) {
                searchInput.value = '';
                clearSearchBtn.classList.add('hidden');
                
                // Remove search parameter from URL and reload
                const url = new URL(window.location.href);
                url.searchParams.delete('search');
                url.searchParams.set('page', '1');
                window.location.href = url.toString();
            }
        }

        // ------------------- PAGINATION FUNCTIONALITY ------------------- //
        function initializePagination() {
            console.log('initializePagination called');
            
            // Use event delegation for pagination and tabs
            document.addEventListener('click', function(e) {
                // Check if the clicked element is a pagination link
                if (e.target.closest('.pagination-btn') && !e.target.closest('.pagination-btn.disabled')) {
                    e.preventDefault();
                    
                    const paginationLink = e.target.closest('.pagination-btn');
                    const url = paginationLink.href;
                    
                    if (url) {
                        console.log('Pagination clicked:', url);
                        loadPage(url);
                    }
                }
                
                // Handle game filter tab clicks
                if (e.target.closest('.tab-btn')) {
                    e.preventDefault();
                    
                    const tabLink = e.target.closest('.tab-btn');
                    const url = tabLink.href;
                    
                    if (url) {
                        console.log('Tab clicked:', url);
                        loadPage(url);
                    }
                }

                // Handle item card clicks (for opening modal)
                if (e.target.closest('.item-card')) {
                    const itemCard = e.target.closest('.item-card');
                    // Don't trigger if clicking the list button
                    if (!e.target.closest('.list-btn')) {
                        const itemPayload = itemCard.getAttribute('data-item-payload');
                        if (itemPayload) {
                            openModal(JSON.parse(itemPayload));
                        }
                    }
                }
            });
        }

        // ------------------- MODAL FUNCTIONALITY ------------------- //
        function initializeModals() {
            console.log('initializeModals called');
            
            // Add click handlers for modal close buttons
            const closeButtons = document.querySelectorAll('.close-btn, .modal .btn.secondary');
            closeButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    const modal = this.closest('.modal');
                    if (modal) {
                        modal.classList.add('hidden');
                    }
                });
            });
            
            // Add handler for trade accepted modal OK button
            const acceptedOkBtn = document.querySelector('#tradeAcceptedModal .btn.primary');
            if (acceptedOkBtn) {
                acceptedOkBtn.addEventListener('click', function() {
                    document.getElementById('tradeAcceptedModal').classList.add('hidden');
                    location.reload();
                });
            }
        }

        // ------------------- INITIAL PAGE LOAD ------------------- //
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM fully loaded, initializing all functionality');
            
            // Initialize all functionality
            initializeSearch();
            initializePagination();
            initializeModals();
            
            // Handle browser back/forward buttons
            window.addEventListener('popstate', function() {
                console.log('Popstate event, loading:', window.location.href);
                loadPage(window.location.href);
            });
        });

        // ------------------- GLOBAL STATE ------------------- //
        window.lastListedItemData = null;
        window.tradeAccepted = false;
        window.isRetryingListing = false;
        window.pollingInterval = null;

        // ------------------- MODAL OPENING FROM BUTTONS ------------------- //
        window.openModalFromButton = function(button) {
            const itemCard = button.closest('.item-card');
            const itemPayload = itemCard.getAttribute('data-item-payload');
            if (itemPayload) {
                openModal(JSON.parse(itemPayload));
            }
        }

        // ------------------- MODAL FUNCTIONS ------------------- //
        window.openModal = function(data) {
            window.lastListedItemData = data;
            console.log('Opening modal with data:', data);

            const setText = (id, value) => {
                const el = document.getElementById(id);
                if(el) {
                    el.textContent = value || '';
                } else {
                    console.warn('Element not found:', id);
                }
            };

            const setValue = (id, value) => {
                const el = document.getElementById(id);
                if(el) {
                    el.value = value || '';
                } else {
                    console.warn('Element not found:', id);
                }
            };

            const setImage = (id, src) => {
                const el = document.getElementById(id);
                if(el) {
                    console.log('Setting image src:', src);
                    el.src = src;
                    el.onerror = function() {
                        console.error('Failed to load image:', src);
                        this.src = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="%23181818"/><text x="50" y="55" font-family="Arial" font-size="10" fill="%23999" text-anchor="middle">No Image</text></svg>';
                    };
                } else {
                    console.error('Image element not found:', id);
                }
            };

            // Set modal display fields
            setText('modalName', data.name);
            setText('modalGame', data.game);
            setText('modalRarity', data.rarity);
            setText('modalAssetId', data.assetId);

            // Set the image
            setImage('modalImage', data.imgUrl);

            // Hidden Inputs
            setValue('modalSteamAssetId', data.assetId);
            setValue('modalClassid', data.classid);
            setValue('modalInstanceid', data.instanceid);
            setValue('modalMarketName', data.name);
            setValue('modalIconUrl', data.iconUrl);
            setValue('modalAppId', data.appid);
            setValue('modalContextId', data.contextid);
            setValue('modalRarityInput', data.rarity);
            setValue('modalLoreInput', data.lore || '');
            setValue('modalTagsInput', data.tags || '');
            setValue('modalRawMetadataInput', JSON.stringify(data.raw_metadata || {}));
            setValue('modalPrice', '');

            // Auction Inputs
            setValue('auctionSteamAssetId', data.assetId);
            setValue('auctionClassid', data.classid);
            setValue('auctionInstanceid', data.instanceid);
            setValue('auctionName', data.name);
            setValue('auctionIconUrl', data.iconUrl);
            setValue('auctionAppId', data.appid);
            setValue('auctionContextId', data.contextid);
            setValue('auctionRarityInput', data.rarity);
            setValue('auctionLoreInput', data.lore || '');
            setValue('auctionTagsInput', data.tags || '');
            setValue('auctionRawMetadataInput', JSON.stringify(data.raw_metadata || {}));

            // Reset form fields
            setValue('startingBid', '');
            setValue('buyoutPrice', '');
            setValue('endTime', '');

            // Show correct modal sections
            showListingOptions();
            
            const modal = document.getElementById('itemModal');
            if(modal) {
                modal.classList.remove('hidden');
                console.log('Modal opened successfully');
            } else {
                console.error('Modal element not found');
            }
        };

        window.closeModal = function() {
            const modal = document.getElementById('itemModal');
            if(modal) modal.classList.add('hidden');
        };

        function showListingOptions() {
            const listingChoice = document.getElementById('listingChoice');
            const marketplaceForm = document.getElementById('marketplaceForm');
            const auctionForm = document.getElementById('auctionForm');
            
            if (listingChoice) listingChoice.style.display = 'block';
            if (marketplaceForm) marketplaceForm.classList.add('hidden');
            if (auctionForm) auctionForm.classList.add('hidden');
        }

        window.showMarketplaceForm = function() {
            const listingChoice = document.getElementById('listingChoice');
            const marketplaceForm = document.getElementById('marketplaceForm');
            const auctionForm = document.getElementById('auctionForm');
            
            if (listingChoice) listingChoice.style.display = 'none';
            if (marketplaceForm) marketplaceForm.classList.remove('hidden');
            if (auctionForm) auctionForm.classList.add('hidden');
        };

        window.showAuctionForm = function() {
            const listingChoice = document.getElementById('listingChoice');
            const marketplaceForm = document.getElementById('marketplaceForm');
            const auctionForm = document.getElementById('auctionForm');
            
            if (listingChoice) listingChoice.style.display = 'none';
            if (marketplaceForm) marketplaceForm.classList.add('hidden');
            if (auctionForm) auctionForm.classList.remove('hidden');
        };

        window.showTradeConfirmModal = function() {
            if (!window.lastListedItemData) return;
            const modal = document.getElementById('tradeConfirmModal');
            if(modal) modal.classList.remove('hidden');
        };

        window.closeTradeConfirmModal = function() {
            const modal = document.getElementById('tradeConfirmModal');
            if(modal) modal.classList.add('hidden');
            if(window.pollingInterval){
                clearInterval(window.pollingInterval);
                window.pollingInterval = null;
            }
        };

        window.showTradeAcceptedModal = function() {
            window.closeTradeConfirmModal();
            window.closeTradeRejectedModal();

            const modal = document.getElementById('tradeAcceptedModal');
            if(modal) modal.classList.remove('hidden');

            const okBtn = document.querySelector('#tradeAcceptedModal .btn.primary');
            if(okBtn){
                okBtn.addEventListener('click', () => {
                    modal.classList.add('hidden');
                    location.reload();
                });
            }
        };

        window.showTradeRejectedModal = function() {
            window.closeTradeConfirmModal();

            const modal = document.getElementById('tradeRejectedModal');
            const countdownEl = document.getElementById('retryCountdown');
            const retryBtn = document.getElementById('retryListingButton');

            if(!modal || !countdownEl || !retryBtn) return;

            modal.classList.remove('hidden');

            let countdown = 30;
            retryBtn.disabled = true;
            countdownEl.textContent = countdown;

            const interval = setInterval(() => {
                countdown--;
                countdownEl.textContent = countdown;
                if(countdown <= 0){
                    clearInterval(interval);
                    retryBtn.disabled = false;
                }
            }, 1000);
        };

        window.closeTradeRejectedModal = function() {
            const modal = document.getElementById('tradeRejectedModal');
            if(modal) modal.classList.add('hidden');
        };

        // ------------------- Close modals when clicking outside ------------------- //
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                closeModal();
                closeTradeConfirmModal();
                closeTradeAcceptedModal();
                closeTradeRejectedModal();
            }
        });

        // ------------------- Escape key to close modals ------------------- //
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeTradeConfirmModal();
                closeTradeAcceptedModal();
                closeTradeRejectedModal();
            }
        });

        // ------------------- List Auction Cooldown ------------------- //
        document.addEventListener("DOMContentLoaded", () => {
            const form = document.getElementById("auctionFormElement");
            if(!form) return;

            const button = form.querySelector("button[type='submit']");
            let cooldown = false;

            form.addEventListener("submit", (e) => {
                if (cooldown) {
                    e.preventDefault();
                    const errorBox = document.getElementById("auctionFormErrors");
                    if (errorBox) {
                        errorBox.innerText = "Please wait 10 seconds before listing again.";
                        errorBox.style.display = "block";
                    }
                    return false;
                }

                cooldown = true;
                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Please wait (10s)...';

                let countdown = 10;
                const interval = setInterval(() => {
                    countdown--;
                    button.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Please wait (${countdown}s)...`;

                    if (countdown <= 0) {
                        clearInterval(interval);
                        cooldown = false;
                        button.disabled = false;
                        button.innerHTML = '<i class="fas fa-gavel"></i> Start Auction';
                        const errorBox = document.getElementById("auctionFormErrors");
                        if (errorBox) errorBox.style.display = "none";
                    }
                }, 1000);
            });
        });

        // ------------------- MARKET POLLING ------------------- //
        window.startTradePollingByDbId = function(dbId){
            if(window.pollingInterval) clearInterval(window.pollingInterval);

            window.pollingInterval = setInterval(async () => {
                try {
                    const res = await fetch(`/api/steam/trade-status/db/${dbId}`);
                    if (!res.ok) {
                        throw new Error(`HTTP error! status: ${res.status}`);
                    }
                    
                    const data = await res.json();
                    console.log('Market polling response:', data);

                    if(data.status === 'accepted'){
                        clearInterval(window.pollingInterval);
                        window.tradeAccepted = true;
                        window.showTradeAcceptedModal();
                    } else if(data.status === 'declined'){
                        clearInterval(window.pollingInterval);
                        window.showTradeRejectedModal();
                    }
                } catch(err){
                    console.error('Market polling error:', err);
                }
            }, 2000);
        };

        // ------------------- AUCTION POLLING ------------------- //
        window.startAuctionPollingByDbId = function(dbId){
            if(window.pollingInterval) clearInterval(window.pollingInterval);

            window.pollingInterval = setInterval(async () => {
                try {
                    const res = await fetch(`/api/auction-bot/trade-status/db/${dbId}`);
                    if (!res.ok) {
                        throw new Error(`HTTP error! status: ${res.status}`);
                    }
                    
                    const data = await res.json();
                    console.log('Auction polling response:', data);

                    if(data.status === 'accepted'){
                        clearInterval(window.pollingInterval);
                        window.tradeAccepted = true;
                        window.showTradeAcceptedModal();
                    } else if(data.status === 'declined'){
                        clearInterval(window.pollingInterval);
                        window.showTradeRejectedModal();
                    }
                } catch(err){
                    console.error('Auction polling error:', err);
                }
            }, 2000); // Reduced to 2 seconds to avoid overwhelming the server
        };

        // ------------------- MARKET FORM ------------------- //
        document.addEventListener("DOMContentLoaded", () => {
            const marketForm = document.getElementById('marketplaceFormElement');
            if(!marketForm) return;

            marketForm.addEventListener('submit', async function(e){
                e.preventDefault();
                
                // Basic validation
                const price = document.getElementById('modalPrice').value;
                if (!price || price < 1) {
                    alert('Please enter a valid price (at least 1 coin)');
                    return;
                }

                const formData = new FormData(this);

                try{
                    const res = await fetch(this.action, {
                        method: 'POST',
                        headers: { 
                            'X-CSRF-TOKEN': this.querySelector('[name="_token"]').value,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await res.json();
                    console.log('Market form response:', data);

                    if(res.ok && data.success){
                        window.closeModal();
                        window.showTradeConfirmModal();
                        if (data.item && data.item.id) {
                            window.startTradePollingByDbId(data.item.id);
                        } else {
                            console.error('Item ID not found in response:', data);
                            window.showTradeRejectedModal();
                        }
                    } else {
                        window.showTradeRejectedModal();
                    }

                } catch(err){
                    console.error('Market form submit error:', err);
                    window.showTradeRejectedModal();
                }
            });
        });

        // ------------------- AUCTION FORM WITH MODALS & POLLING ------------------- //
        document.addEventListener("DOMContentLoaded", () => {
            const auctionForm = document.getElementById('auctionFormElement');
            if(!auctionForm) return;

            auctionForm.addEventListener('submit', async function(e){
                e.preventDefault();

                const errorEl = document.getElementById('auctionFormErrors');
                if (errorEl) {
                    errorEl.style.display = 'none';
                    errorEl.innerHTML = '';
                }

                const messages = [];

                const startingBid = parseFloat(document.getElementById('startingBid').value) || 0;
                const buyoutPrice = parseFloat(document.getElementById('buyoutPrice').value);
                // ✅ Removed reservePrice completely
                const endTimeInput = document.getElementById('endTime').value;

                if(startingBid <= 0) messages.push('Starting Bid must be at least 1.');
                if(!isNaN(buyoutPrice) && buyoutPrice <= startingBid){
                    messages.push('Buyout Price must be greater than Starting Bid.');
                }

                if (endTimeInput) {
                    const endTime = new Date(endTimeInput);
                    const now = new Date();
                    const minDurationMs = 8 * 24 * 60 * 60 * 1000; // 8 days
                    if (endTime - now < minDurationMs) {
                        messages.push('Auction End Time must be at least 8 days from now.');
                    }
                }

                if(messages.length > 0){
                    if (errorEl) {
                        errorEl.innerHTML = messages.join('<br>');
                        errorEl.style.display = 'block';
                    } else {
                        alert(messages.join('\n'));
                    }
                    return;
                }

                const formData = new FormData(this);

                try {
                    const res = await fetch(this.action, {
                        method: 'POST',
                        headers: { 
                            'X-CSRF-TOKEN': this.querySelector('[name="_token"]').value,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await res.json();
                    console.log('Auction form response:', data);

                    if(res.ok && data.success){
                        window.closeModal();
                        window.showTradeConfirmModal();
                        const auctionId = data.auction?.id || data.item?.id;
                        if(auctionId) {
                            window.startAuctionPollingByDbId(auctionId);
                        } else {
                            console.error('Auction ID not found in response:', data);
                            window.showTradeRejectedModal();
                        }
                    } else {
                        if(data.errors){
                            const serverMessages = [];
                            for(const field in data.errors){
                                data.errors[field].forEach(msg => serverMessages.push(msg));
                            }
                            if (errorEl) {
                                errorEl.innerHTML = serverMessages.map(escapeHtml).join('<br>');
                                errorEl.style.display = 'block';
                            } else {
                                alert(serverMessages.join('\n'));
                            }
                        } else if(data.message){
                            if (errorEl) {
                                errorEl.textContent = data.message;
                                errorEl.style.display = 'block';
                            } else {
                                alert(data.message);
                            }
                        } else {
                            const errorMsg = 'An unexpected error occurred.';
                            if (errorEl) {
                                errorEl.textContent = errorMsg;
                                errorEl.style.display = 'block';
                            } else {
                                alert(errorMsg);
                            }
                        }
                    }

                } catch(err){
                    console.error('Auction form submit error:', err);
                    const errorMsg = 'Network error. Please try again.';
                    if (errorEl) {
                        errorEl.textContent = errorMsg;
                        errorEl.style.display = 'block';
                    } else {
                        alert(errorMsg);
                    }
                }
            });
        });

        // ------------------- RETRY BUTTON ------------------- //
        document.addEventListener("DOMContentLoaded", () => {
            const retryBtn = document.getElementById('retryListingButton');
            if (retryBtn) {
                retryBtn.addEventListener('click', function(){
                    window.isRetryingListing = true;
                    if(window.lastListedItemData){
                        window.openModal(window.lastListedItemData);
                        window.closeTradeRejectedModal();
                    }
                });
            }
        });

        // ------------------- Initialize event listeners ------------------- //
        document.addEventListener("DOMContentLoaded", function() {
            // Add click handlers for modal close buttons
            const closeButtons = document.querySelectorAll('.close-btn, .modal .btn.secondary');
            closeButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    const modal = this.closest('.modal');
                    if (modal) {
                        modal.classList.add('hidden');
                    }
                });
            });
            
            // Add handler for trade accepted modal OK button
            const acceptedOkBtn = document.querySelector('#tradeAcceptedModal .btn.primary');
            if (acceptedOkBtn) {
                acceptedOkBtn.addEventListener('click', function() {
                    document.getElementById('tradeAcceptedModal').classList.add('hidden');
                    location.reload();
                });
            }
        });

        // ------------------- TRADE DISABLED BLOCK ------------------- //
        document.addEventListener('DOMContentLoaded', () => {
            const inventoryContainer = document.querySelector('.inventory-container');
            const tradeDisabled = inventoryContainer?.dataset.tradeDisabled === "1";

            if(tradeDisabled) {
                console.log('You are trade banned. - blocking all modal openings');

                document.querySelectorAll('.inventory-grid .item-card').forEach(card => {
                    card.style.pointerEvents = 'none';
                    card.style.opacity = '0.6';
                });

                document.querySelectorAll('.inventory-grid .list-btn').forEach(btn => {
                    btn.disabled = true;
                    btn.title = "Trading is disabled by admin";
                });

                window.openModalFromButton = function() { return false; };
                window.openModal = function() { return false; };
            }
        });
    </script>
</body>
</html>