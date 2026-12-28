<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Auction Won: {{ $item->name ?? 'Unknown Item' }} - GameStuff</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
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
            padding: 16px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background elements */
        .auction-won-bg-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .auction-won-bg-element {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(196, 43, 72, 0.1) 0%, rgba(196, 43, 72, 0) 70%);
            animation: auction-won-float 15s infinite linear;
        }

        .auction-won-bg-element:nth-child(1) {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .auction-won-bg-element:nth-child(2) {
            width: 150px;
            height: 150px;
            top: 70%;
            left: 80%;
            animation-delay: -5s;
        }

        .auction-won-bg-element:nth-child(3) {
            width: 100px;
            height: 100px;
            top: 40%;
            left: 85%;
            animation-delay: -10s;
        }

        @keyframes auction-won-float {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        /* Container */
        .auction-won-container {
            max-width: 1300px;
            margin: 0 auto;
            animation: auction-won-fadeIn 0.4s ease;
            position: relative;
        }

        @keyframes auction-won-fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* CRITICAL FIX - Header Structure */
        .auction-won-page-header-wrapper {
            position: relative;
            margin-bottom: 30px;
        }

        /* Ensure the x-header component stays above everything */
        .auction-won-header-component {
            position: relative;
            z-index: 1000;
        }

        /* Page Title Header */
        .auction-won-page-title-header {
            padding: 16px 0;
            border-bottom: 1px solid var(--border);
            text-align: center;
            width: 100%;
            margin-top: 10px;
            position: relative;
            z-index: 1;
        }

        .auction-won-header-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 16px;
            width: 100%;
        }

        .auction-won-header-titles {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .auction-won-header-titles h1 {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, var(--text) 0%, var(--text-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
            line-height: 1.2;
            text-align: center;
            width: 100%;
        }

        .auction-won-header-subtitle {
            text-align: center;
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .auction-won-nav-btn, .auction-won-back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 16px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            text-decoration: none;
            font-size: 0.85rem;
            min-width: 120px;
            z-index: 10;
            position: relative;
        }

        .auction-won-nav-btn:hover, .auction-won-back-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .auction-won-status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 16px;
            background: var(--accent);
            color: white;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .auction-won-status-badge.active {
            background: var(--success);
            animation: auction-won-pulse-glow 2s infinite;
        }

        .auction-won-status-badge.ended {
            background: var(--text-muted);
        }

        @keyframes auction-won-pulse-glow {
            0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }

        /* Ensure dropdowns appear above everything */
        .auction-won-profile-dropdown,
        .auction-won-notification-dropdown {
            z-index: 1001 !important;
        }

        /* Mobile-specific fixes */
        @media (max-width: 768px) {
            .auction-won-page-header-wrapper {
                margin-bottom: 20px;
            }
            
            .auction-won-header-component {
                position: relative;
                z-index: 1000;
            }
            
            .auction-won-page-title-header {
                margin-top: 0;
                padding: 10px 0;
                margin-bottom: 15px;
            }
            
            .auction-won-header-content {
                gap: 12px;
            }
            
            /* Ensure user controls are always clickable */
            .auction-won-user-controls {
                position: relative;
                z-index: 1000;
            }
            
            .auction-won-profile-container,
            .auction-won-notification-container {
                position: relative;
                z-index: 1001;
            }
        }

        /* Winner Announcement */
        .auction-won-winner-announcement {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            padding: 20px 16px;
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            border-radius: var(--radius);
            color: var(--success);
            margin-bottom: 24px;
            text-align: center;
        }

        .auction-won-winner-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: var(--success);
            color: white;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .auction-won-winner-message {
            font-size: 1rem;
            font-weight: 500;
            line-height: 1.4;
        }

        /* Auction Layout - IMPROVED ALIGNMENT */
        .auction-won-layout {
            display: flex;
            flex-direction: column;
            gap: 24px;
            margin-bottom: 30px;
        }

        /* Item Column */
        .auction-won-item-column {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .auction-won-item-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .auction-won-item-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 1;
            transition: var(--transition);
        }

        .auction-won-item-image-container {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }

        .auction-won-item-image {
            width: 160px;
            height: 160px;
            object-fit: contain;
            border-radius: var(--radius-sm);
            background: var(--card-bg-light);
            padding: 12px;
        }

        .auction-won-item-content {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .auction-won-item-name {
            font-family: 'Torus', sans-serif;
            font-weight: 700;
            color: var(--text);
            font-size: 1.4rem;
            line-height: 1.3;
            text-align: center;
            word-wrap: break-word;
        }

        .auction-won-item-details {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .auction-won-detail-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }

        .auction-won-detail-group.lore {
            align-items: flex-start;
            gap: 8px;
        }

        .auction-won-detail-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .auction-won-detail-value {
            color: var(--text);
            text-align: left;
            font-size: 0.95rem;
            line-height: 1.4;
        }

        .auction-won-lore-text {
            font-style: italic;
            color: var(--text-muted);
            line-height: 1.5;
            font-size: 0.9rem;
        }

        .auction-won-rarity-common { color: #b0c3d9; }
        .auction-won-rarity-uncommon { color: #5e98d9; }
        .auction-won-rarity-rare { color: #4b69ff; }
        .auction-won-rarity-mythical { color: #8847ff; }
        .auction-won-rarity-legendary { color: #d32ce6; }
        .auction-won-rarity-ancient { color: #eb4b4b; }
        .auction-won-rarity-immortal { color: #e4ae39; }

        /* Bid Section */
        .auction-won-bid-section {
            background: var(--card-bg-light);
            border-radius: var(--radius);
            padding: 20px;
            border: 1px solid var(--border);
        }

        .auction-won-current-bid {
            text-align: center;
            margin-bottom: 20px;
        }

        .auction-won-bid-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .auction-won-current-bid .auction-won-bid-amount {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--warning);
            flex-wrap: wrap;
        }

        .auction-won-currency {
            font-size: 1rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .auction-won-bid-actions {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .auction-won-bid-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 20px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 1rem;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
            width: 100%;
        }

        .auction-won-bid-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .auction-won-bid-btn.cooldown {
            background: var(--text-muted);
            cursor: not-allowed;
        }

        .auction-won-bid-error, .auction-won-ended {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 14px 16px;
            background: rgba(217, 85, 79, 0.1);
            border: 1px solid rgba(217, 85, 79, 0.3);
            border-radius: var(--radius);
            color: var(--danger);
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .auction-won-ended {
            background: rgba(168, 168, 179, 0.1);
            border: 1px solid rgba(168, 168, 179, 0.3);
            color: var(--text-muted);
        }

        .auction-won-connect-steam-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: rgba(30, 144, 255, 0.1);
            border: 1px solid rgba(30, 144, 255, 0.3);
            border-radius: var(--radius-sm);
            color: #1e90ff;
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            font-size: 0.85rem;
            margin-top: 8px;
        }

        .auction-won-connect-steam-btn:hover {
            background: rgba(30, 144, 255, 0.2);
        }

        /* Live Column */
        .auction-won-live-column {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .auction-won-live-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
        }

        .auction-won-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            background: var(--card-bg-light);
            border-bottom: 1px solid var(--border);
        }

        .auction-won-card-header h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: 'Torus', sans-serif;
            font-weight: 600;
            color: var(--text);
            font-size: 1rem;
        }

        .auction-won-live-indicator {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            background: rgba(217, 85, 79, 0.1);
            border: 1px solid rgba(217, 85, 79, 0.3);
            border-radius: 20px;
            color: var(--danger);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .auction-won-pulse {
            width: 6px;
            height: 6px;
            background: var(--danger);
            border-radius: 50%;
            animation: auction-won-pulse 2s infinite;
        }

        @keyframes auction-won-pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .auction-won-card-content {
            padding: 20px;
            max-height: 300px;
            overflow-y: auto;
        }

        /* Leaderboard */
        #auction-won-leaderboard {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .auction-won-leaderboard-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }

        .auction-won-leaderboard-row:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .auction-won-rank {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background: var(--border);
            border-radius: 50%;
            font-weight: 700;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .auction-won-rank-first {
            background: linear-gradient(135deg, #ffd700, #ffa500);
            color: #000;
        }

        .auction-won-rank-second {
            background: linear-gradient(135deg, #c0c0c0, #a0a0a0);
            color: #000;
        }

        .auction-won-rank-third {
            background: linear-gradient(135deg, #cd7f32, #a56a28);
            color: #000;
        }

        .auction-won-leaderboard-user {
            flex: 1;
            font-weight: 600;
            color: var(--text);
            font-size: 0.9rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .auction-won-leaderboard-bid {
            font-weight: 600;
            color: var(--warning);
            font-size: 0.75rem;
            flex-shrink: 0;
        }

        /* Bid History - Clean and specific styling */
        .auction-won-bid-history {
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-height: 250px;
            overflow-y: auto;
        }

        .auction-won-bid-history .auction-won-bid-entry {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 12px;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            transition: var(--transition);
            gap: 12px;
        }

        .auction-won-bid-history .auction-won-bid-entry:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .auction-won-bid-history .auction-won-bid-entry.your-bid {
            background: rgba(92, 68, 169, 0.1);
            border-left: 3px solid var(--accent);
        }

        .auction-won-bid-history .auction-won-bidder-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
            flex: 1;
            min-width: 0;
            text-align: left;
        }

        .auction-won-bid-history .auction-won-bidder-name {
            font-weight: 600;
            color: var(--text);
            font-size: 0.9rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .auction-won-bid-history .auction-won-bid-amount {
            font-size: 0.8rem;
            color: var(--warning);
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .auction-won-bid-history .auction-won-bid-time {
            font-size: 0.75rem;
            color: var(--text-muted);
            flex-shrink: 0;
            margin-top: 2px;
        }

        /* Coin icon styling for bid history */
        .auction-won-bid-history .fa-coins {
            font-size: 0.7rem;
            color: var(--warning);
        }

        .auction-won-system-message {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            background: rgba(255, 193, 7, 0.1);
            border-radius: var(--radius-sm);
            color: var(--warning);
            font-size: 0.8rem;
            font-style: italic;
            line-height: 1.3;
        }

        .auction-won-system-message.auction-won-ended-msg {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            font-style: normal;
            font-weight: 500;
        }

        /* Loading State */
        .auction-won-loading-state {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 30px 20px;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .auction-won-empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            padding: 30px 20px;
            color: var(--text-muted);
            text-align: center;
            font-size: 0.9rem;
        }

        /* Modal - MOBILE FIRST */
        .auction-won-modal {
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
            padding: 16px;
            backdrop-filter: blur(8px);
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .auction-won-modal.active {
            opacity: 1;
            visibility: visible;
        }

        .auction-won-modal-content {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            max-width: 100%;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: var(--shadow-lg);
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }

        .auction-won-modal.active .auction-won-modal-content {
            transform: translateY(0);
        }

        .auction-won-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border);
        }

        .auction-won-modal-header h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: 'Torus', sans-serif;
            font-weight: 600;
            color: var(--text);
            font-size: 1.2rem;
        }

        .auction-won-close-btn {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1.2rem;
            transition: var(--transition);
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .auction-won-close-btn:hover {
            color: var(--danger);
            background: rgba(217, 85, 79, 0.1);
        }

        /* Forms */
        .auction-won-form-group {
            margin-bottom: 18px;
        }

        .auction-won-form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.9rem;
        }

        .auction-won-input-with-icon {
            position: relative;
        }

        .auction-won-input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .auction-won-form-input {
            width: 100%;
            padding: 12px 12px 12px 40px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 0.95rem;
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
        }

        .auction-won-form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .auction-won-input-hint {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 6px;
        }

        /* Warning Box */
        .auction-won-warning-box {
            display: flex;
            gap: 10px;
            padding: 14px;
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: var(--radius);
            margin-bottom: 18px;
        }

        .auction-won-warning-icon {
            color: var(--warning);
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .auction-won-warning-content {
            flex: 1;
        }

        .auction-won-warning-content strong {
            display: block;
            margin-bottom: 4px;
            color: var(--warning);
            font-size: 0.9rem;
        }

        .auction-won-warning-content p {
            color: var(--text-light);
            font-size: 0.85rem;
            line-height: 1.4;
        }

        /* Acknowledgment */
        .auction-won-acknowledgment {
            margin-bottom: 20px;
        }

        .auction-won-checkbox-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            cursor: pointer;
            font-size: 0.85rem;
            color: var(--text-light);
            line-height: 1.4;
        }

        .auction-won-checkbox-label input {
            display: none;
        }

        .auction-won-checkmark {
            width: 18px;
            height: 18px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: 4px;
            position: relative;
            flex-shrink: 0;
            transition: var(--transition);
            margin-top: 2px;
        }

        .auction-won-checkbox-label input:checked + .auction-won-checkmark {
            background: var(--accent);
            border-color: var(--accent);
        }

        .auction-won-checkbox-label input:checked + .auction-won-checkmark::after {
            content: "";
            position: absolute;
            left: 5px;
            top: 1px;
            width: 5px;
            height: 9px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }

        /* Modal Actions */
        .auction-won-modal-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .auction-won-confirm-btn, .auction-won-cancel-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
            width: 100%;
        }

        .auction-won-confirm-btn {
            background: var(--accent);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .auction-won-confirm-btn:hover:not(:disabled) {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .auction-won-confirm-btn:disabled {
            background: var(--text-muted);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .auction-won-cancel-btn {
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .auction-won-cancel-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* Auction Overlay */
        .auction-won-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            animation: auction-won-fadeIn 0.5s ease;
            padding: 16px;
        }

        .auction-won-overlay-text {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px 24px;
            max-width: 100%;
            text-align: center;
            box-shadow: var(--shadow-lg);
            animation: auction-won-scaleIn 0.5s ease;
        }

        @keyframes auction-won-scaleIn {
            from {
                opacity: 0;
                transform: scale(0.8);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Action Buttons */
        .auction-won-action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .auction-won-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 20px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
            min-width: 140px;
        }

        .auction-won-btn.success {
            background: var(--success);
            color: white;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .auction-won-btn.success:hover:not(:disabled) {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }

        .auction-won-btn.secondary {
            background: var(--card-bg);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .auction-won-btn.secondary:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .auction-won-btn:disabled {
            background: var(--text-muted);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Success/Error Modal Styles */
        .auction-won-modal-icon {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .auction-won-success-modal .auction-won-modal-icon {
            color: var(--success);
        }

        .auction-won-error-modal .auction-won-modal-icon {
            color: var(--danger);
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

        /* ========== RESPONSIVE BREAKPOINTS ========== */

        /* Tablet and larger mobile devices */
        @media (min-width: 480px) {
            body {
                padding: 18px;
            }
            
            .auction-won-header-content {
                gap: 18px;
            }
            
            .auction-won-header-titles h1 {
                font-size: 2rem;
            }
            
            .auction-won-item-image {
                width: 180px;
                height: 180px;
            }
            
            .auction-won-item-name {
                font-size: 1.5rem;
            }
            
            .auction-won-current-bid .auction-won-bid-amount {
                font-size: 1rem;
            }
            
            .auction-won-modal-content {
                max-width: 400px;
                padding: 28px;
            }
            
            .auction-won-modal-actions {
                flex-direction: row;
            }
        }

        /* Small tablets */
        @media (min-width: 640px) {
            body {
                padding: 20px;
            }
            
            .auction-won-header-content {
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                gap: 16px;
            }
            
            .auction-won-header-titles h1 {
                font-size: 2rem;
            }
            
            .auction-won-item-card {
                padding: 25px;
            }
            
            .auction-won-detail-group {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }
            
            .auction-won-detail-value {
                text-align: right;
            }
        }

        /* Tablets and small laptops */
        @media (min-width: 768px) {
            .auction-won-header-content {
                margin-bottom: 18px;
                gap: 20px;
            }
            
            .auction-won-header-titles h1 {
                font-size: 2.2rem;
            }
            
            .auction-won-layout {
                display: grid;
                grid-template-columns: 1.5fr 1fr;
                gap: 30px;
            }
            
            .auction-won-item-image {
                width: 200px;
                height: 200px;
            }
            
            .auction-won-item-name {
                font-size: 1.7rem;
            }
            
            .auction-won-current-bid .auction-won-bid-amount {
                font-size: 1rem;
            }
            
            .auction-won-modal-content {
                max-width: 450px;
                padding: 30px;
            }
        }

        /* Desktop */
        @media (min-width: 1024px) {
            body {
                padding: 24px;
            }
            
            .auction-won-page-title-header {
                margin-bottom: 40px;
                padding: 20px 0;
            }
            
            .auction-won-header-content {
                margin-bottom: 20px;
            }

            .auction-won-current-bid .auction-won-bid-amount {
                font-size: 1.2rem;
            }
            
            .auction-won-header-titles h1 {
                font-size: 2.5rem;
            }
            
            .auction-won-layout {
                gap: 40px;
                margin-bottom: 40px;
            }
            
            .auction-won-item-column {
                gap: 30px;
            }
            
            .auction-won-item-card {
                padding: 30px;
            }
            
            .auction-won-item-content {
                gap: 24px;
            }
            
            .auction-won-item-details {
                gap: 16px;
            }
            
            .auction-won-live-column {
                gap: 30px;
            }
            
            .auction-won-card-content {
                max-height: 400px;
            }
            
            .auction-won-bid-history {
                max-height: 300px;
            }
        }

        /* Large desktop */
        @media (min-width: 1200px) {
            .auction-won-modal-content {
                max-width: 500px;
            }
        }

        @media (max-width: 480px) {
            .auction-won-page-title-header {
                padding: 15px 0;
                margin-bottom: 15px;
            }
            
            .auction-won-header-titles h1 {
                font-size: 1.5rem;
                line-height: 1.3;
            }
            
            .auction-won-profile-circle {
                width: 56px;
                height: 56px;
            }
            
            .auction-won-notification-btn {
                width: 44px;
                height: 44px;
            }
            
            .auction-won-header-content {
                gap: 12px;
            }
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
        }

        /* Touch device optimizations */
        @media (hover: none) and (pointer: coarse) {
            .auction-won-nav-btn:hover, .auction-won-back-btn:hover,
            .auction-won-bid-btn:hover,
            .auction-won-confirm-btn:hover:not(:disabled),
            .auction-won-cancel-btn:hover,
            .auction-won-btn:hover:not(:disabled) {
                transform: none;
            }
            
            .auction-won-item-card:hover::before {
                opacity: 1;
            }
        }

        #auction-won-logoutModal.auction-won-modal {
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        #auction-won-logoutModal.auction-won-modal:not(.hidden) {
            opacity: 1;
            visibility: visible;
        }

        #auction-won-logoutModal.auction-won-modal .auction-won-modal-content {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: var(--shadow-lg);
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }

        #auction-won-logoutModal.auction-won-modal:not(.hidden) .auction-won-modal-content {
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="auction-won-bg-elements">
        <div class="auction-won-bg-element"></div>
        <div class="auction-won-bg-element"></div>
        <div class="auction-won-bg-element"></div>
    </div>

    <x-left-navigation />
    <div class="auction-won-container">
        <!-- Header Wrapper to properly separate the components -->
        <div class="auction-won-page-header-wrapper">
            <!-- x-header component with profile/logout buttons -->
            <div class="auction-won-header-component">
                <x-header />
            </div>
            
            <!-- Page Title Header -->
            <header class="auction-won-page-title-header">
                <div class="auction-won-header-content">
                    <!-- Centered Title -->
                    <div class="auction-won-header-titles">
                        <h1>Auction Results</h1>
                    </div>
                    
                    <!-- Auction Status Badge -->
                    <div class="auction-won-header-subtitle">
                        <span class="auction-won-status-badge ended">
                            <i class="fas fa-trophy"></i>
                            Auction Won
                        </span>
                    </div>
                </div>
            </header>
        </div>

        <!-- Winner Announcement -->
        <div class="auction-won-winner-announcement">
            <div class="auction-won-winner-badge">
                <i class="fas fa-trophy"></i> Auction Winner
            </div>
            <div class="auction-won-winner-message">
                Congratulations! You won this auction with a bid of {{ number_format(intval($item->current_bid ?? 0)) }} GSCoins!
            </div>
        </div>

        <div class="auction-won-layout">
            <!-- Left Column - Item Details -->
            <div class="auction-won-item-column">
                <div class="auction-won-item-card">
                    <div class="auction-won-item-image-container">
                        @php
                            // Steam image URLs with fallbacks
                            $steamUrls = [
                                "https://steamcommunity-a.akamaihd.net/economy/image/" . ($item->icon_url ?? ''),
                                "https://community.cloudflare.steamstatic.com/economy/image/" . ($item->icon_url ?? ''),
                                "http://cdn.steamcommunity.com/economy/image/" . ($item->icon_url ?? ''),
                                $item->full_icon_url ?? ''
                            ];
                        @endphp
                        <img src="{{ $steamUrls[0] }}" 
                             alt="{{ $item->name ?? 'Unknown Item' }}" 
                             class="auction-won-item-image"
                             data-fallback1="{{ $steamUrls[1] }}"
                             data-fallback2="{{ $steamUrls[2] }}"
                             data-fallback3="{{ $steamUrls[3] }}"
                             onerror="handleImageError(this)" />
                    </div>
                    
                    <div class="auction-won-item-content">
                        <h2 class="auction-won-item-name">{{ $item->name ?? 'Unknown Item' }}</h2>
                        
                        <div class="auction-won-item-details">
                            <div class="auction-won-detail-group">
                                <span class="auction-won-detail-label">
                                    <i class="fas fa-gamepad"></i> Game
                                </span>
                                <span class="auction-won-detail-value">{{ $gameName ?? 'Unknown Game' }}</span>
                            </div>
                            
                            <div class="auction-won-detail-group">
                                <span class="auction-won-detail-label">
                                    <i class="fas fa-gem"></i> Rarity
                                </span>
                                <span class="auction-won-detail-value auction-won-rarity-{{ strtolower($item->rarity ?? 'common') }}">
                                    {{ $item->rarity ?? 'Unknown' }}
                                </span>
                            </div>
                            
                            <div class="auction-won-detail-group">
                                <span class="auction-won-detail-label">
                                    <i class="fas fa-tags"></i> Tags
                                </span>
                                <span class="auction-won-detail-value">{{ $item->tags ?? 'None' }}</span>
                            </div>
                            
                            @if($item->lore)
                            <div class="auction-won-detail-group lore">
                                <span class="auction-won-detail-label">
                                    <i class="fas fa-scroll"></i> Description
                                </span>
                                <span class="auction-won-detail-value auction-won-lore-text">{{ $item->lore }}</span>
                            </div>
                            @endif
                        </div>

                        <!-- Winning Bid Section -->
                        <div class="auction-won-bid-section">
                            <div class="auction-won-current-bid">
                                <div class="auction-won-bid-label">Final Winning Bid</div>
                                <div class="auction-won-bid-amount">
                                    <i class="fas fa-coins"></i>
                                    <span id="auction-won-current-bid">{{ number_format(intval($item->current_bid ?? 0)) }}</span>
                                    <span class="auction-won-currency">GSCoins</span>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <form method="POST" action="{{ route('auction.receive', $item->id) }}" id="auction-won-receiveForm" data-item-id="{{ $item->id }}">
                                @csrf
                                <div class="auction-won-bid-actions">
                                    @if($item->bot_status === 'delivered')
                                        <div class="auction-won-ended">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Item Already Received</span>
                                        </div>
                                    @else
                                        <button type="submit" class="auction-won-bid-btn">
                                            <i class="fas fa-gift"></i>
                                            Receive Item
                                        </button>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Additional Info -->
            <div class="auction-won-live-column">
                <div class="auction-won-live-card">
                    <div class="auction-won-card-header">
                        <h3>
                            <i class="fas fa-info-circle"></i>
                            Auction Information
                        </h3>
                    </div>
                    <div class="auction-won-card-content">
                        <div class="auction-won-item-details">
                            <div class="auction-won-detail-group">
                                <span class="auction-won-detail-label">
                                    <i class="fas fa-trophy"></i> Your Status
                                </span>
                                <span class="auction-won-detail-value" style="color: var(--success); font-weight: 600;">
                                    Winner
                                </span>
                            </div>
                            
                            <div class="auction-won-detail-group">
                                <span class="auction-won-detail-label">
                                    <i class="fas fa-clock"></i> Auction Ended
                                </span>
                                <span class="auction-won-detail-value">
                                    {{ $item->updated_at->format('M d, Y H:i') ?? 'Unknown' }}
                                </span>
                            </div>
                            
                            <div class="auction-won-detail-group">
                                <span class="auction-won-detail-label">
                                    <i class="fas fa-robot"></i> Bot Status
                                </span>
                                <span class="auction-won-detail-value" style="color: {{ $item->bot_status === 'delivered' ? 'var(--success)' : 'var(--warning)' }}; font-weight: 600;">
                                    {{ ucfirst($item->bot_status ?? 'pending') }}
                                </span>
                            </div>
                        </div>

                        <!-- Instructions -->
                        <div style="background: var(--card-bg-light); border-radius: var(--radius); padding: 16px; margin-top: 20px;">
                            <h4 style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; color: var(--text-light);">
                                <i class="fas fa-lightbulb"></i> Next Steps
                            </h4>
                            <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.5;">
                                @if($item->bot_status === 'delivered')
                                    Your item has been successfully delivered to your inventory.
                                @else
                                    Click "Receive Item" to initiate the trade. Make sure your Steam trade URL is set and you're logged into Steam.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="auction-won-receiveSuccessModal" class="auction-won-modal">
        <div class="auction-won-modal-content auction-won-success-modal">
            <div class="auction-won-modal-header">
                <h3>Success!</h3>
                <button class="auction-won-close-btn" onclick="closeAuctionWonReceiveSuccessModal()" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="auction-won-modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <p id="auction-won-receiveSuccessMessage">Successfully initiated trade for item receive. Please check your Steam client to proceed.</p>
            <div class="auction-won-modal-actions">
                <button class="auction-won-btn success" onclick="closeAuctionWonReceiveSuccessModal()">Continue</button>
            </div>
        </div>
    </div>

    <!-- Failed Modal -->
    <div id="auction-won-receiveFailedModal" class="auction-won-modal">
        <div class="auction-won-modal-content auction-won-error-modal">
            <div class="auction-won-modal-header">
                <h3>Reception Failed</h3>
                <button class="auction-won-close-btn" onclick="closeAuctionWonBuyFailedModal()" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="auction-won-modal-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <p>
                <span id="auction-won-receiveFailedText">Item reception failed!</span>
                Retry in <span id="auction-won-retryCountdown">30</span> seconds.
            </p>
            <div class="auction-won-modal-actions">
                <button id="auction-won-retryReceiveButton" class="auction-won-btn success" disabled>
                    <i class="fas fa-redo"></i> Retry Now
                </button>
            </div>
        </div>
    </div>

    <script>
        // Image Error Handling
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
                img.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAwIiBoZWlnaHQ9IjMwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMWExYTFhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxNiIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg==';
            }
        }

        let auctionWonPollingInterval = null;

        // ===== Modal Controls =====
        function showAuctionWonSuccessModal(message = 'Item received successfully!') {
            document.getElementById('auction-won-receiveSuccessMessage').textContent = message;
            document.getElementById('auction-won-receiveSuccessModal').classList.add('active');
        }

        function closeAuctionWonReceiveSuccessModal() {
            document.getElementById('auction-won-receiveSuccessModal').classList.remove('active');
        }

        function showAuctionWonFailedModal(message = 'Item reception failed!') {
            document.getElementById('auction-won-receiveFailedText').textContent = message;
            document.getElementById('auction-won-receiveFailedModal').classList.add('active');
            startAuctionWonRetryCountdown();
        }

        function closeAuctionWonBuyFailedModal() {
            document.getElementById('auction-won-receiveFailedModal').classList.remove('active');
        }

        function startAuctionWonRetryCountdown() {
            const countdownEl = document.getElementById('auction-won-retryCountdown');
            const retryBtn = document.getElementById('auction-won-retryReceiveButton');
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
        }

        // ===== Polling for trade status =====
        function startAuctionWonPolling(itemId){
            if(auctionWonPollingInterval) clearInterval(auctionWonPollingInterval);
            auctionWonPollingInterval = setInterval(async () => {
                try{
                    const res = await fetch(`/api/auction-bot/trade-status/db/${itemId}`);
                    const data = await res.json();
                    if(data.status === 'pending') return;
                    clearInterval(auctionWonPollingInterval);

                    if(data.status === 'accepted'){ 
                        closeAuctionWonReceiveSuccessModal(); 
                        showAuctionWonFailedModal('Trade could not be completed.'); 
                    }
                    else if(data.status === 'delivered'){ 
                        closeAuctionWonBuyFailedModal(); 
                        closeAuctionWonReceiveSuccessModal(); 
                        showAuctionWonSuccessModal('Trade delivered successfully!'); 
                    }
                    else if(data.status === 'declined'){ 
                        closeAuctionWonReceiveSuccessModal(); 
                        showAuctionWonFailedModal('Trade was declined.'); 
                    }
                } catch(err){ 
                    console.error('Polling error:', err); 
                }
            }, 1000);
        }

        // ===== Form Submission =====
        const auctionWonReceiveForm = document.getElementById('auction-won-receiveForm');
        auctionWonReceiveForm?.addEventListener('submit', async e => {
            e.preventDefault();
            const itemId = auctionWonReceiveForm.dataset.itemId;
            const csrfToken = auctionWonReceiveForm.querySelector('input[name="_token"]').value;

            try {
                const res = await fetch(auctionWonReceiveForm.action, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                    body: JSON.stringify({ _token: csrfToken, id: itemId })
                });
                const data = await res.json();
                console.log('Receive response:', data);

                if(!res.ok || !data.success){
                    showAuctionWonFailedModal('Reception failed.');
                } else {
                    showAuctionWonSuccessModal('Item received! Thank you!');
                    startAuctionWonPolling(itemId); // Start polling after successful receive
                }

            } catch(err){
                console.error('Receive request error:', err);
                showAuctionWonFailedModal('Bot unreachable. Try again later.');
            }
        });

        // Retry button triggers receive again
        document.getElementById('auction-won-retryReceiveButton').addEventListener('click', () => {
            closeAuctionWonBuyFailedModal();
            auctionWonReceiveForm?.dispatchEvent(new Event('submit'));
        });

        // Close modals when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('auction-won-modal')) {
                closeAuctionWonReceiveSuccessModal();
                closeAuctionWonBuyFailedModal();
            }
        });

        // Escape key to close modals
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAuctionWonReceiveSuccessModal();
                closeAuctionWonBuyFailedModal();
            }
        });
    </script>
</body>
</html>