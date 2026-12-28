<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GameStuff - Gaming Marketplace</title>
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

        /* Header Section */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }

        .logo i {
            font-size: 2rem;
        }

        .welcome-message {
            font-family: 'Torus', sans-serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, var(--text) 0%, var(--text-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .welcome-subtitle {
            color: var(--text-muted);
            font-size: 1rem;
            margin-top: 8px;
        }

        .auth-buttons {
            display: flex;
            gap: 12px;
        }

        .register-btn, .login-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .register-btn {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .login-btn {
            background: var(--card-bg);
            border: 1px solid var(--border);
            color: var(--text-light);
        }

        .login-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
        }

        /* Stats Bar */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-item {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-item::before {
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

        .stat-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .stat-item:hover::before {
            opacity: 1;
        }

        .stat-value {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Navigation Section */
        .nav-section {
            margin-bottom: 30px;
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

        /* Items Grid - EXACTLY COPIED FROM FIRST CODE */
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
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 24px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: var(--radius);
            transition: var(--transition);
            font-weight: 600;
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

        /* Item Badges - Custom for guest marketplace */
        .item-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            z-index: 2;
        }

        .market-badge {
            background: var(--accent);
            color: white;
        }

        .auction-badge {
            background: var(--warning);
            color: #000;
        }

        .game-badge {
            display: inline-block;
            padding: 4px 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 10px;
        }

        .guest-login-prompt {
            text-align: center;
            margin-top: 8px;
            font-size: 0.8rem;
            color: var(--text-muted);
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

        /* Guest Features Section */
        .guest-features {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 40px;
            margin-top: 40px;
        }

        .features-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            text-align: center;
            margin-bottom: 30px;
            letter-spacing: -0.5px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
        }

        .feature-card {
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            text-align: center;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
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

        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow);
            border-color: var(--primary);
        }

        .feature-card:hover::before {
            opacity: 1;
        }

        .feature-icon {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 16px;
        }

        .feature-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 12px;
        }

        .feature-desc {
            color: var(--text-muted);
            font-size: 0.9rem;
            line-height: 1.5;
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

        #filterModal .modal-content {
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

        /* Center content for informational and warning modals */
        .modal-content.modal-info,
        .modal-content.modal-warning {
            text-align: center;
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
            
            .stats-bar {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .welcome-message {
                font-size: 2rem;
            }

            .auth-buttons {
                justify-content: center;
                width: 100%;
            }

            .auth-buttons button {
                flex: 1;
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
            
            .stats-bar {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .nav-row {
                justify-content: flex-start;
                overflow-x: auto;
                padding-bottom: 10px;
                -webkit-overflow-scrolling: touch;
            }
            
            .nav-btn {
                white-space: nowrap;
                flex-shrink: 0;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .container {
                padding: 0;
            }

            .welcome-message {
                font-size: 1.6rem;
            }

            .section-title {
                font-size: 1.4rem;
            }

            .auth-buttons {
                flex-direction: column;
                width: 100%;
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
            
            .stat-item {
                padding: 15px;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .item-card {
                min-height: auto;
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

    <!-- Main container -->
    <div class="container">
        <!-- Header Section -->
        <div class="header">
            <div class="logo-section">
                <div class="logo">
                    <i class="fas fa-gamepad"></i>
                    <span>GameStuff</span>
                </div>
                <div class="welcome-section">
                    <h1 class="welcome-message">
                        Discover Gaming Treasures
                    </h1>
                    <p class="welcome-subtitle">Trade, collect, and upgrade your gaming inventory</p>
                </div>
            </div>

            <div class="auth-buttons">
                <button class="register-btn" onclick="window.location.href='{{ route('register') }}'">
                    <i class="fas fa-user-plus"></i> Join Now
                </button>
                <form action="{{ route('login') }}" method="GET" style="margin: 0;">
                    <button type="submit" class="login-btn">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </button>
                </form>
            </div>
        </div>

        <!-- Stats Bar -->
        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-value">{{ $ListedItems->count() + $AuctionItems->count() }}</div>
                <div class="stat-label">Items Available</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">2</div>
                <div class="stat-label">Supported Games</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">Secure</div>
                <div class="stat-label">Trading</div>
            </div>
        </div>

        <!-- Navigation Section -->
        <div class="nav-section">
            <div class="nav-row">
                <a href="javascript:void(0)" class="nav-btn active" data-filter="all">
                    <i class="fas fa-th-large"></i> All Items
                </a>
                <a href="javascript:void(0)" class="nav-btn" data-filter="market">
                    <i class="fas fa-shopping-cart"></i> Market
                </a>
                <a href="javascript:void(0)" class="nav-btn" data-filter="auction">
                    <i class="fas fa-gavel"></i> Auctions
                </a>
                <a href="javascript:void(0)" class="nav-btn" data-game="730">
                    <i class="fas fa-crosshairs"></i> CS2 Items
                </a>
                <a href="javascript:void(0)" class="nav-btn" data-game="570">
                    <i class="fas fa-fist-raised"></i> Dota 2 Items
                </a>
            </div>
        </div>

        <!-- Search Section -->
        <div class="search-section">
            <div class="search-container">
                <input type="text" class="search-box" id="searchBox" placeholder="Search for items, skins, weapons..." />
                <div class="search-icon">
                    <i class="fas fa-search"></i>
                </div>
                <div class="search-results" id="searchResults"></div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Combined Items Section -->
            <div class="listing-section active">
                <div class="listing-header">
                    <h2 class="section-title">Featured Items</h2>
                    
                    <!-- Filter Modal Button -->
                    <div class="filter-section">
                        <button class="filter-modal-btn" id="filterModalBtn">
                            <i class="fas fa-filter"></i> Filter & Sort
                        </button>
                    </div>
                </div>
                
                <!-- Combined Items Grid - EXACTLY COPIED ITEM CARD STRUCTURE -->
                <div class="items-grid" id="itemsContainer">
                    <!-- Market Items -->
                    @forelse ($ListedItems as $item)
                        @if ($item->status !== 'sold')
                            <div class="item-card" 
                                data-appid="{{ $item->appid }}" 
                                data-type="market" 
                                data-price="{{ $item->price }}" 
                                data-name="{{ strtolower($item->name) }}" 
                                data-created="{{ $item->created_at->timestamp }}">

                                <!-- Item Badge for Market -->
                                <div class="item-badge market-badge">
                                    <i class="fas fa-tag"></i> Market
                                </div>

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
                                    
                                    <p class="item-detail item-price">
                                        <strong>Price:</strong>
                                        {{ number_format($item->price) }} GSCoins
                                    </p>

                                    <p class="item-detail">Listed on: {{ $item->trade_locked_until ? $item->trade_locked_until->format('F j, Y, g:i a') : 'N/A' }}</p>
                                    <p class="item-detail item-listed-by">
                                        Listed by: 
                                        <a href="javascript:void(0)" onclick="showGuestLoginModal()" style="color: var(--primary); text-decoration: none; cursor: pointer;">
                                            {{ $item->user->username }}
                                        </a>
                                    </p>
                                </div>

                                <div class="item-actions">
                                    <!-- CHANGED: Allow guests to view market items using the existing route -->
                                    <a href="{{ route('user.view-item', [
                                        'appid' => $item->appid,
                                        'classid' => $item->classid,
                                        'instanceid' => $item->instanceid,
                                        'assetid' => $item->steam_asset_id,
                                    ]) }}" class="view-item-btn">
                                        <i class="fas fa-eye"></i> View Item
                                    </a>
                                    <div class="guest-login-prompt">
                                        <p>Sign in to purchase</p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @empty
                    @endforelse

                    <!-- Auction Items -->
                    @forelse ($AuctionItems as $item)
                        <div class="item-card" 
                            data-appid="{{ $item->appid }}" 
                            data-type="auction" 
                            data-price="{{ $item->starting_bid }}" 
                            data-name="{{ strtolower($item->name) }}" 
                            data-created="{{ $item->created_at->timestamp }}">

                            <!-- Item Badge for Auction -->
                            <div class="item-badge auction-badge">
                                <i class="fas fa-gavel"></i> Auction
                            </div>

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
                                
                                <p class="item-detail item-price">
                                    <strong>Starting Bid:</strong>
                                    {{ number_format($item->starting_bid) }} GSCoins
                                </p>

                                <p class="item-detail">Auction ends: {{ $item->end_time ? $item->end_time->format('F j, Y, g:i a') : 'N/A' }}</p>
                                <p class="item-detail item-listed-by">
                                    Listed by: 
                                    <a href="javascript:void(0)" onclick="showGuestLoginModal()" style="color: var(--primary); text-decoration: none; cursor: pointer;">
                                        {{ $item->user->username }}
                                    </a>
                                </p>
                            </div>

                            <div class="item-actions">
                                <!-- KEPT: Auction items still restricted for guests -->
                                <a href="javascript:void(0)" onclick="showGuestLoginModal()" class="view-item-btn">
                                    <i class="fas fa-eye"></i> View Auction
                                </a>
                                <div class="guest-login-prompt">
                                    <p>Sign in to place bid</p>
                                </div>
                            </div>
                        </div>
                    @empty
                    @endforelse

                    <!-- Empty State if no items at all -->
                    @if($ListedItems->count() == 0 && $AuctionItems->count() == 0)
                        <div class="empty-state">
                            <i class="fas fa-box-open empty-icon"></i>
                            <h3 class="empty-title">No Items Available</h3>
                            <p class="empty-description">There are no items available at the moment. Check back later!</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Guest Features Section -->
            <div class="guest-features">
                <h3 class="features-title">Why Join GameStuff?</h3>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h4 class="feature-title">Buy & Sell Items</h4>
                        <p class="feature-desc">Trade in-game items securely with other players</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <h4 class="feature-title">GSCoins System</h4>
                        <p class="feature-desc">Use our secure currency for all transactions</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4 class="feature-title">Secure Trading</h4>
                        <p class="feature-desc">Protected transactions with trade lock system</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4 class="feature-title">Community</h4>
                        <p class="feature-desc">Join thousands of gamers in our marketplace</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Modal -->
    <div id="filterModal" class="modal hidden">
        <div class="modal-content modal-info">
            <button class="close-btn" onclick="closeFilterModal()">
                <i class="fas fa-times"></i>
            </button>
            
            <h2 class="modal-title">Filter & Sort Items</h2>
            
            <div class="filter-modal-content">
                <div class="filter-group">
                    <label class="filter-label" for="game">Game</label>
                    <select class="filter-select" id="game">
                        <option value="all">All Games</option>
                        <option value="570">DOTA 2</option>
                        <option value="7300">Counter-Strike 2</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label" for="itemType">Item Type</label>
                    <select class="filter-select" id="itemType">
                        <option value="all">All Items</option>
                        <option value="market">Market Items</option>
                        <option value="auction">Auction Items</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label" for="priceRange">Price Range (e.g. 1-100)</label>
                    <div class="price-range-container">
                        <input type="text" class="filter-input price-range-input" id="priceRange" placeholder="Min - Max" />
                    </div>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label" for="sortBy">Sort By</label>
                    <select class="filter-select" id="sortBy">
                        <option value="newest">Newest First</option>
                        <option value="price-low">Price: Low to High</option>
                        <option value="price-high">Price: High to Low</option>
                        <option value="name">Name: A to Z</option>
                    </select>
                </div>
                
                <div class="filter-modal-actions">
                    <button class="apply-filters-btn" id="applyFilters" onclick="applyFilters()">
                        Apply Filters
                    </button>
                    <button class="apply-filters-btn secondary" id="resetFilters" onclick="resetFilters()">
                        Reset Filters
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Guest Login Prompt Modal -->
    <div id="guestLoginModal" class="modal hidden">
        <div class="modal-content modal-info">
            <div class="modal-icon">
                <i class="fas fa-user-lock"></i>
            </div>
            <h3>Sign In Required</h3>
            <p>You need to be logged in to view auctions, bid on auctions, and interact with other members of the community.</p>
            <div class="modal-buttons">
                <button class="modal-btn primary" onclick="redirectToLogin()">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
                <button class="modal-btn secondary" onclick="redirectToRegister()">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
                <button class="modal-btn secondary" onclick="closeGuestLoginModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="{{ asset('js/escape-html.js') }}"></script>
    <script>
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

        // Filter modal functions
        function openFilterModal() {
            const modal = document.getElementById('filterModal');
            modal.classList.remove('hidden');
        }

        function closeFilterModal() {
            const modal = document.getElementById('filterModal');
            modal.classList.add('hidden');
        }

        // Guest login modal functions
        function showGuestLoginModal() {
            const modal = document.getElementById('guestLoginModal');
            modal.classList.remove('hidden');
        }

        function closeGuestLoginModal() {
            const modal = document.getElementById('guestLoginModal');
            modal.classList.add('hidden');
        }

        function redirectToLogin() {
            window.location.href = '{{ route('login') }}';
        }

        function redirectToRegister() {
            window.location.href = '{{ route('register') }}';
        }

        // Filter functions
        function applyFilters() {
            const gameFilter = document.getElementById('game').value;
            const itemTypeFilter = document.getElementById('itemType').value;
            const priceRange = document.getElementById('priceRange').value;
            const sortBy = document.getElementById('sortBy').value;
            
            console.log('Applying filters:', { gameFilter, itemTypeFilter, priceRange, sortBy });
            
            let items = Array.from(document.querySelectorAll('.item-card'));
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
                
                // Item type filter
                if (itemTypeFilter !== 'all') {
                    const itemType = item.getAttribute('data-type');
                    if (itemType !== itemTypeFilter) {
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
            sortItems(sortBy);
            
            // Update UI
            updateFilterResults(visibleItems);
            
            // Close modal
            closeFilterModal();
        }
        
        function sortItems(sortBy) {
            const container = document.getElementById('itemsContainer');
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
        
        function updateFilterResults(visibleCount) {
            const totalItems = document.querySelectorAll('.item-card').length;
            const sectionTitle = document.querySelector('.section-title');
            const activeButton = document.querySelector('.nav-btn.active');
            
            let filterText = 'Featured Items';
            
            if (activeButton) {
                const filterType = activeButton.getAttribute('data-filter');
                const gameFilter = activeButton.getAttribute('data-game');
                
                if (filterType === 'market') filterText = 'Market Items';
                else if (filterType === 'auction') filterText = 'Auction Items';
                else if (gameFilter === '730') filterText = 'CS2 Items';
                else if (gameFilter === '570') filterText = 'Dota 2 Items';
            }
            
            if (visibleCount === 0) {
                sectionTitle.textContent = `No ${filterText} Available`;
            } else if (visibleCount === totalItems) {
                sectionTitle.textContent = filterText;
            } else {
                sectionTitle.textContent = `${filterText} (${visibleCount} of ${totalItems})`;
            }
        }
        
        function resetFilters() {
            document.getElementById('game').value = 'all';
            document.getElementById('itemType').value = 'all';
            document.getElementById('priceRange').value = '';
            document.getElementById('sortBy').value = 'newest';
            
            applyFilters();
        }

        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded - initializing guest dashboard');
            
            // Filter modal functionality
            const filterModalBtn = document.getElementById('filterModalBtn');
            if (filterModalBtn) {
                filterModalBtn.addEventListener('click', openFilterModal);
            }

            // Navigation buttons functionality
            const navButtons = document.querySelectorAll('.nav-btn');
            navButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active class from all buttons
                    navButtons.forEach(btn => btn.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    // Get filter type
                    const filterType = this.getAttribute('data-filter');
                    const gameFilter = this.getAttribute('data-game');
                    
                    let items = Array.from(document.querySelectorAll('.item-card'));
                    let visibleItems = 0;
                    
                    // Apply filters based on button clicked
                    items.forEach(item => {
                        let shouldShow = true;
                        const itemAppId = item.getAttribute('data-appid');
                        const itemType = item.getAttribute('data-type');
                        
                        // All Items: Show everything
                        if (filterType === 'all') {
                            shouldShow = true;
                        }
                        // Market: Only market items (both CS2 and Dota 2)
                        else if (filterType === 'market') {
                            if (itemType !== 'market') {
                                shouldShow = false;
                            }
                        }
                        // Auctions: Only auction items (both CS2 and Dota 2)
                        else if (filterType === 'auction') {
                            if (itemType !== 'auction') {
                                shouldShow = false;
                            }
                        }
                        // CS2 Items: Only CS2 items (both market & auction)
                        else if (gameFilter === '730') {
                            if (itemAppId !== '730') {
                                shouldShow = false;
                            }
                        }
                        // Dota 2 Items: Only Dota 2 items (both market & auction)
                        else if (gameFilter === '570') {
                            if (itemAppId !== '570') {
                                shouldShow = false;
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
                    
                    // Update UI
                    updateFilterResults(visibleItems);
                });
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

            // Helper functions
            function performSearch(query) {
                console.log(`Searching for: ${query}`);
                
                searchResults.innerHTML = `
                    <div class="result-item">Searching for "${escapeHtml(query)}"...</div>
                `;
                searchResults.style.display = 'block';
                
                filterItemsBySearch(query);
            }

            function filterItemsBySearch(query) {
                const items = document.querySelectorAll('.item-card');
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
                
                if (!hasMatches) {
                    searchResults.innerHTML = '<div class="result-item">No items found matching your search</div>';
                }
            }

            function showAllItems() {
                const items = document.querySelectorAll('.item-card');
                items.forEach(item => {
                    item.style.display = 'block';
                });
            }
        });

        // Close modals when clicking outside
        document.addEventListener('click', function(e) {
            if(e.target.id === 'guestLoginModal') {
                closeGuestLoginModal();
            }
            if(e.target.id === 'filterModal') {
                closeFilterModal();
            }
        });

        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeGuestLoginModal();
                closeFilterModal();
            }
        });
    </script>
</body>
</html>