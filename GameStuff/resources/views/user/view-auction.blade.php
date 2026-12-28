<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Auction: {{ $item->name }} - GameStuff</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="auth-id" content="{{ auth()->id() }}">
    <meta name="auction-id" content="{{ $item->id }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.socket.io/4.7.2/socket.io.min.js"></script>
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
        .auction-bg-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .auction-bg-element {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(196, 43, 72, 0.1) 0%, rgba(196, 43, 72, 0) 70%);
            animation: auction-float 15s infinite linear;
        }

        .auction-bg-element:nth-child(1) {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .auction-bg-element:nth-child(2) {
            width: 150px;
            height: 150px;
            top: 70%;
            left: 80%;
            animation-delay: -5s;
        }

        .auction-bg-element:nth-child(3) {
            width: 100px;
            height: 100px;
            top: 40%;
            left: 85%;
            animation-delay: -10s;
        }

        @keyframes auction-float {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        /* Container */
        .auction-container {
            max-width: 1300px;
            margin: 0 auto;
            animation: auction-fadeIn 0.4s ease;
            position: relative;
        }

        @keyframes auction-fadeIn {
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
        .auction-page-header-wrapper {
            position: relative;
            margin-bottom: 30px;
        }

        /* Ensure the x-header component stays above everything */
        .auction-header-component {
            position: relative;
            z-index: 1000;
        }

        /* Page Title Header */
        .auction-page-title-header {
            padding: 16px 0;
            border-bottom: 1px solid var(--border);
            text-align: center;
            width: 100%;
            margin-top: 10px;
            position: relative;
            z-index: 1;
        }

        .auction-header-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
        }

        .auction-header-titles {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .auction-header-titles h1 {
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

        .auction-header-subtitle {
            text-align: center;
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .auction-nav-btn, .auction-back-btn {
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
            min-width: 140px;
        }

        .auction-nav-btn:hover, .auction-back-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .auction-status-badge {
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

        .auction-status-badge.active {
            background: var(--success);
            animation: auction-pulse-glow 2s infinite;
        }

        .auction-status-badge.ended {
            background: var(--text-muted);
        }

        @keyframes auction-pulse-glow {
            0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }

        /* Ensure dropdowns appear above everything */
        .auction-profile-dropdown,
        .auction-notification-dropdown {
            z-index: 1001 !important;
        }

        /* Mobile-specific fixes */
        @media (max-width: 768px) {
            .auction-page-header-wrapper {
                margin-bottom: 20px;
            }
            
            .auction-header-component {
                position: relative;
                z-index: 1000;
            }
            
            .auction-page-title-header {
                margin-top: 0;
                padding: 10px 0;
                margin-bottom: 15px;
            }
            
            .auction-header-content {
                gap: 12px;
            }
            
            /* Ensure user controls are always clickable */
            .auction-user-controls {
                position: relative;
                z-index: 1000;
            }
            
            .auction-profile-container,
            .auction-notification-container {
                position: relative;
                z-index: 1001;
            }
        }

        /* Winner Announcement */
        .auction-winner-announcement {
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

        .auction-winner-badge {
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

        .auction-winner-message {
            font-size: 1rem;
            font-weight: 500;
            line-height: 1.4;
        }

        /* Auction Layout - IMPROVED ALIGNMENT */
        .auction-layout {
            display: flex;
            flex-direction: column;
            gap: 24px;
            margin-bottom: 30px;
        }

        /* Item Column */
        .auction-item-column {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .auction-item-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .auction-item-card::before {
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

        .auction-item-image-container {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }

        .auction-item-image {
            width: 160px;
            height: 160px;
            object-fit: contain;
            border-radius: var(--radius-sm);
            background: var(--card-bg-light);
            padding: 12px;
        }

        .auction-item-content {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .auction-item-name {
            font-family: 'Torus', sans-serif;
            font-weight: 700;
            color: var(--text);
            font-size: 1.4rem;
            line-height: 1.3;
            text-align: center;
            word-wrap: break-word;
        }

        .auction-item-details {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .auction-detail-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }

        .auction-detail-group.lore {
            align-items: flex-start;
            gap: 8px;
        }

        .auction-detail-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .auction-detail-value {
            color: var(--text);
            text-align: left;
            font-size: 0.95rem;
            line-height: 1.4;
        }

        .auction-lore-text {
            font-style: italic;
            color: var(--text-muted);
            line-height: 1.5;
            font-size: 0.9rem;
        }

        .auction-rarity-common { color: #b0c3d9; }
        .auction-rarity-uncommon { color: #5e98d9; }
        .auction-rarity-rare { color: #4b69ff; }
        .auction-rarity-mythical { color: #8847ff; }
        .auction-rarity-legendary { color: #d32ce6; }
        .auction-rarity-ancient { color: #eb4b4b; }
        .auction-rarity-immortal { color: #e4ae39; }

        /* Bid Section */
        .auction-bid-section {
            background: var(--card-bg-light);
            border-radius: var(--radius);
            padding: 20px;
            border: 1px solid var(--border);
        }

        .auction-current-bid {
            text-align: center;
            margin-bottom: 20px;
        }

        .auction-bid-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .auction-current-bid .auction-bid-amount {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--warning);
            flex-wrap: wrap;
        }

        .auction-currency {
            font-size: 1rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .auction-bid-actions {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .auction-bid-btn {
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

        .auction-bid-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .auction-bid-btn.cooldown {
            background: var(--text-muted);
            cursor: not-allowed;
        }

        .auction-bid-error, .auction-ended {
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

        .auction-ended {
            background: rgba(168, 168, 179, 0.1);
            border: 1px solid rgba(168, 168, 179, 0.3);
            color: var(--text-muted);
        }

        .auction-connect-steam-btn {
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

        .auction-connect-steam-btn:hover {
            background: rgba(30, 144, 255, 0.2);
        }

        /* Live Column */
        .auction-live-column {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .auction-live-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
        }

        .auction-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            background: var(--card-bg-light);
            border-bottom: 1px solid var(--border);
        }

        .auction-card-header h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: 'Torus', sans-serif;
            font-weight: 600;
            color: var(--text);
            font-size: 1rem;
        }

        .auction-live-indicator {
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

        .auction-pulse {
            width: 6px;
            height: 6px;
            background: var(--danger);
            border-radius: 50%;
            animation: auction-pulse 2s infinite;
        }

        @keyframes auction-pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .auction-card-content {
            padding: 20px;
            max-height: 300px;
            overflow-y: auto;
        }

        /* Leaderboard */
        #auction-leaderboard {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .auction-leaderboard-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }

        .auction-leaderboard-row:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .auction-rank {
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

        .auction-rank-first {
            background: linear-gradient(135deg, #ffd700, #ffa500);
            color: #000;
        }

        .auction-rank-second {
            background: linear-gradient(135deg, #c0c0c0, #a0a0a0);
            color: #000;
        }

        .auction-rank-third {
            background: linear-gradient(135deg, #cd7f32, #a56a28);
            color: #000;
        }

        .auction-leaderboard-user {
            flex: 1;
            font-weight: 600;
            color: var(--text);
            font-size: 0.9rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .auction-leaderboard-bid {
            font-weight: 600;
            color: var(--warning);
            font-size: 0.75rem;
            flex-shrink: 0;
        }

        /* Bid History - Clean and specific styling */
        .auction-bid-history {
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-height: 250px;
            overflow-y: auto;
        }

        .auction-bid-history .auction-bid-entry {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 12px;
            background: var(--card-bg-light);
            border-radius: var(--radius-sm);
            transition: var(--transition);
            gap: 12px;
        }

        .auction-bid-history .auction-bid-entry:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .auction-bid-history .auction-bid-entry.your-bid {
            background: rgba(92, 68, 169, 0.1);
            border-left: 3px solid var(--accent);
        }

        .auction-bid-history .auction-bidder-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
            flex: 1;
            min-width: 0;
            text-align: left;
        }

        .auction-bid-history .auction-bidder-name {
            font-weight: 600;
            color: var(--text);
            font-size: 0.9rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .auction-bid-history .auction-bid-amount {
            font-size: 0.8rem;
            color: var(--warning);
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .auction-bid-history .auction-bid-time {
            font-size: 0.75rem;
            color: var(--text-muted);
            flex-shrink: 0;
            margin-top: 2px;
        }

        /* Coin icon styling for bid history */
        .auction-bid-history .fa-coins {
            font-size: 0.7rem;
            color: var(--warning);
        }

        .auction-system-message {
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

        .auction-system-message.auction-ended-msg {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
            font-style: normal;
            font-weight: 500;
        }

        /* Loading State */
        .auction-loading-state {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 30px 20px;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .auction-empty-state {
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
        .auction-modal {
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

        .auction-modal.active {
            opacity: 1;
            visibility: visible;
        }

        .auction-modal-content {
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

        .auction-modal.active .auction-modal-content {
            transform: translateY(0);
        }

        .auction-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border);
        }

        .auction-modal-header h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: 'Torus', sans-serif;
            font-weight: 600;
            color: var(--text);
            font-size: 1.2rem;
        }

        .auction-close-btn {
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

        .auction-close-btn:hover {
            color: var(--danger);
            background: rgba(217, 85, 79, 0.1);
        }

        /* Forms */
        .auction-form-group {
            margin-bottom: 18px;
        }

        .auction-form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.9rem;
        }

        .auction-input-with-icon {
            position: relative;
        }

        .auction-input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .auction-form-input {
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

        .auction-form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        .auction-input-hint {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 6px;
        }

        /* Warning Box */
        .auction-warning-box {
            display: flex;
            gap: 10px;
            padding: 14px;
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: var(--radius);
            margin-bottom: 18px;
        }

        .auction-warning-icon {
            color: var(--warning);
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .auction-warning-content {
            flex: 1;
        }

        .auction-warning-content strong {
            display: block;
            margin-bottom: 4px;
            color: var(--warning);
            font-size: 0.9rem;
        }

        .auction-warning-content p {
            color: var(--text-light);
            font-size: 0.85rem;
            line-height: 1.4;
        }

        /* Acknowledgment */
        .auction-acknowledgment {
            margin-bottom: 20px;
        }

        .auction-checkbox-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            cursor: pointer;
            font-size: 0.85rem;
            color: var(--text-light);
            line-height: 1.4;
        }

        .auction-checkbox-label input {
            display: none;
        }

        .auction-checkmark {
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

        .auction-checkbox-label input:checked + .auction-checkmark {
            background: var(--accent);
            border-color: var(--accent);
        }

        .auction-checkbox-label input:checked + .auction-checkmark::after {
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
        .auction-modal-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .auction-confirm-btn, .auction-cancel-btn {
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

        .auction-confirm-btn {
            background: var(--accent);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .auction-confirm-btn:hover:not(:disabled) {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .auction-confirm-btn:disabled {
            background: var(--text-muted);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .auction-cancel-btn {
            background: var(--card-bg-light);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .auction-cancel-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* Auction Overlay */
        .auction-overlay {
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
            animation: auction-fadeIn 0.5s ease;
            padding: 16px;
        }

        .auction-overlay-text {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px 24px;
            max-width: 100%;
            text-align: center;
            box-shadow: var(--shadow-lg);
            animation: auction-scaleIn 0.5s ease;
        }

        @keyframes auction-scaleIn {
            from {
                opacity: 0;
                transform: scale(0.8);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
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
            
            .auction-header-content {
                gap: 18px;
            }
            
            .auction-header-titles h1 {
                font-size: 2rem;
            }
            
            .auction-item-image {
                width: 180px;
                height: 180px;
            }
            
            .auction-item-name {
                font-size: 1.5rem;
            }
            
            .auction-current-bid .auction-bid-amount {
                font-size: 1rem;
            }
            
            .auction-modal-content {
                max-width: 400px;
                padding: 28px;
            }
            
            .auction-modal-actions {
                flex-direction: row;
            }
        }

        /* Small tablets */
        @media (min-width: 640px) {
            body {
                padding: 20px;
            }
            
            .auction-header-content {
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                gap: 16px;
            }
            
            .auction-header-titles h1 {
                font-size: 2rem;
            }
            
            .auction-item-card {
                padding: 25px;
            }
            
            .auction-detail-group {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }
            
            .auction-detail-value {
                text-align: right;
            }
        }

        /* Tablets and small laptops */
        @media (min-width: 768px) {
            .auction-header-content {
                margin-bottom: 18px;
            }
            
            .auction-header-titles h1 {
                font-size: 2.2rem;
            }
            
            .auction-layout {
                display: grid;
                grid-template-columns: 1.5fr 1fr;
                gap: 30px;
            }
            
            .auction-item-image {
                width: 200px;
                height: 200px;
            }
            
            .auction-item-name {
                font-size: 1.7rem;
            }
            
            .auction-current-bid .auction-bid-amount {
                font-size: 1rem;
            }
            
            .auction-modal-content {
                max-width: 450px;
                padding: 30px;
            }
        }

        /* Desktop */
        @media (min-width: 1024px) {
            body {
                padding: 24px;
            }
            
            .auction-page-title-header {
                margin-bottom: 40px;
                padding: 20px 0;
            }
            
            .auction-header-content {
                margin-bottom: 20px;
            }

            .auction-current-bid .auction-bid-amount {
                font-size: 1.2rem;
            }
            
            .auction-header-titles h1 {
                font-size: 2.5rem;
            }
            
            .auction-layout {
                gap: 40px;
                margin-bottom: 40px;
            }
            
            .auction-item-column {
                gap: 30px;
            }
            
            .auction-item-card {
                padding: 30px;
            }
            
            .auction-item-content {
                gap: 24px;
            }
            
            .auction-item-details {
                gap: 16px;
            }
            
            .auction-live-column {
                gap: 30px;
            }
            
            .auction-card-content {
                max-height: 400px;
            }
            
            .auction-bid-history {
                max-height: 300px;
            }
        }

        /* Large desktop */
        @media (min-width: 1200px) {
            .auction-modal-content {
                max-width: 500px;
            }
        }

        @media (max-width: 480px) {
            .auction-page-title-header {
                padding: 15px 0;
                margin-bottom: 15px;
            }
            
            .auction-header-titles h1 {
                font-size: 1.5rem;
                line-height: 1.3;
            }
            
            .auction-profile-circle {
                width: 56px;
                height: 56px;
            }
            
            .auction-notification-btn {
                width: 44px;
                height: 44px;
            }
            
            .auction-header-content {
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
            .auction-nav-btn:hover, .auction-back-btn:hover,
            .auction-bid-btn:hover,
            .auction-confirm-btn:hover:not(:disabled),
            .auction-cancel-btn:hover {
                transform: none;
            }
            
            .auction-item-card:hover::before {
                opacity: 1;
            }
        }

        #auction-logoutModal.auction-modal {
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        #auction-logoutModal.auction-modal:not(.hidden) {
            opacity: 1;
            visibility: visible;
        }

        #auction-logoutModal.auction-modal .auction-modal-content {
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

        #auction-logoutModal.auction-modal:not(.hidden) .auction-modal-content {
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="auction-bg-elements">
        <div class="auction-bg-element"></div>
        <div class="auction-bg-element"></div>
        <div class="auction-bg-element"></div>
    </div>

    <x-left-navigation />
    <div class="auction-container">
        <!-- Header Wrapper to properly separate the components -->
        <div class="auction-page-header-wrapper">
            <!-- x-header component with profile/logout buttons -->
            <div class="auction-header-component">
                <x-header />
            </div>
            
            <!-- Page Title Header -->
            <header class="auction-page-title-header">
                <div class="auction-header-content">
                    <!-- Centered Title -->
                    <div class="auction-header-titles">
                        <h1>Live Auction</h1>
                    </div>
                    
                    <!-- Auction Status Badge -->
                    <div class="auction-header-subtitle">
                        <span class="auction-status-badge {{ $item->listing_status == 0 ? 'ended' : 'active' }}">
                            <i class="fas {{ $item->listing_status == 0 ? 'fa-flag-checkered' : 'fa-bolt' }}"></i>
                            {{ $item->listing_status == 0 ? 'Auction Ended' : 'Bidding Active' }}
                        </span>
                    </div>
                </div>
            </header>
        </div>

        <!-- Auction End Announcement -->
        @if($item->listing_status == 0)
            @if($item->highest_bidder_id)
                <div class="auction-winner-announcement">
                    <div class="auction-winner-badge">
                        <i class="fas fa-trophy"></i> Auction Winner
                    </div>
                    <div class="auction-winner-message">
                        Congratulations to <strong>{{ $item->highestBidder->username }}</strong> who won this item with a bid of {{ number_format($item->current_bid) }} GSCoins!
                    </div>
                </div>
            @else
                <div class="auction-winner-announcement">
                    <div class="auction-winner-message">
                        Auction ended — no bids were placed.
                    </div>
                </div>
            @endif
        @endif

        <div class="auction-layout">
            <!-- Left Column - Item Details -->
            <div class="auction-item-column">
                <div class="auction-item-card">
                    <div class="auction-item-image-container">
                        @php
                            // Steam image URLs with fallbacks
                            $steamUrls = [
                                "https://steamcommunity-a.akamaihd.net/economy/image/" . ($item->icon_url ?? ''),
                                "https://community.cloudflare.steamstatic.com/economy/image/" . ($item->icon_url ?? ''),
                                "http://cdn.steamcommunity.com/economy/image/" . ($item->icon_url ?? ''),
                                $item->full_icon_url // original
                            ];
                        @endphp
                        <img src="{{ $steamUrls[0] }}" 
                             alt="{{ $item->name }}" 
                             class="auction-item-image"
                             data-fallback1="{{ $steamUrls[1] }}"
                             data-fallback2="{{ $steamUrls[2] }}"
                             data-fallback3="{{ $steamUrls[3] }}"
                             onerror="handleImageError(this)" />
                    </div>
                    
                    <div class="auction-item-content">
                        <h2 class="auction-item-name">{{ $item->name }}</h2>
                        
                        <div class="auction-item-details">
                            <div class="auction-detail-group">
                                <span class="auction-detail-label">
                                    <i class="fas fa-gamepad"></i> Game
                                </span>
                                <span class="auction-detail-value">{{ $gameName }}</span>
                            </div>
                            
                            <div class="auction-detail-group">
                                <span class="auction-detail-label">
                                    <i class="fas fa-gem"></i> Rarity
                                </span>
                                <span class="auction-detail-value auction-rarity-{{ strtolower($item->rarity ?? 'common') }}">
                                    {{ $item->rarity ?? 'Unknown' }}
                                </span>
                            </div>
                            
                            <div class="auction-detail-group">
                                <span class="auction-detail-label">
                                    <i class="fas fa-tags"></i> Tags
                                </span>
                                <span class="auction-detail-value">{{ $item->tags ?? 'None' }}</span>
                            </div>
                            
                            @if($item->lore)
                            <div class="auction-detail-group lore">
                                <span class="auction-detail-label">
                                    <i class="fas fa-scroll"></i> Description
                                </span>
                                <span class="auction-detail-value auction-lore-text">{{ $item->lore }}</span>
                            </div>
                            @endif
                        </div>

                        <!-- Current Bid Section -->
                        <div class="auction-bid-section">
                            <div class="auction-current-bid">
                                <div class="auction-bid-label">Current Bid</div>
                                <div class="auction-bid-amount">
                                    <i class="fas fa-coins"></i>
                                    <span id="auction-current-bid">{{ number_format($item->current_bid ?? 0) }}</span>
                                    <span class="auction-currency">GSCoins</span>
                                </div>
                            </div>

                            <!-- Bid Actions -->
                            <div class="auction-bid-actions">
                                @php
                                    $auctionEnded = $item->listing_status == 0; // Simplified check
                                @endphp

                                @if($auctionEnded)
                                    <div class="auction-ended">
                                        <i class="fas fa-flag-checkered"></i>
                                        <span>This auction has ended. No further bids can be placed.</span>
                                    </div>
                                @else
                                    @if(auth()->check())
                                        @php
                                            $user = auth()->user();
                                            $highestBid = (int) ($item->current_bid ?? $item->starting_bid);
                                            $nextBid = $highestBid + 1;
                                            $canBid = $user->id !== $item->user_id && !$user->trade_disabled;
                                        @endphp

                                        @if(!$user->steam_id)
                                            <div class="auction-bid-error">
                                                <i class="fas fa-exclamation-circle"></i>
                                                <span>You need to link your GameStuff account to Steam before bidding.</span>
                                                <a href="{{ route('steam.login') }}" class="auction-connect-steam-btn" style="color: #1e90ff;">
                                                    <i class="fab fa-steam"></i> Connect Steam
                                                </a>
                                            </div>
                                        @elseif($user->trade_disabled)
                                            <div class="auction-bid-error" style="color: #b71c1c; font-weight: bold;">
                                                ⚠ You are trade banned until 
                                                {{ $user->trade_ban_ends_at ? \Carbon\Carbon::parse($user->trade_ban_ends_at)->format('M d, Y H:i') : 'an unknown time' }}.
                                            </div>
                                        @elseif($user->id === $item->user_id)
                                            <div class="auction-bid-error">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                <span>You cannot bid on your own auction.</span>
                                            </div>
                                        @else
                                            <button id="auction-openBidModal" class="auction-bid-btn">
                                                <i class="fas fa-gavel"></i>
                                                Place Your Bid
                                            </button>
                                        @endif
                                    @else
                                        <div class="auction-bid-error">
                                            <i class="fas fa-sign-in-alt"></i>
                                            <span>Please log in to place a bid.</span>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Live Data -->
            <div class="auction-live-column">
                <!-- Leaderboard -->
                <div class="auction-live-card">
                    <div class="auction-card-header">
                        <h3>
                            <i class="fas fa-trophy"></i>
                            Live Leaderboard
                        </h3>
                        <div class="auction-live-indicator">
                            <span class="auction-pulse"></span>
                            LIVE
                        </div>
                    </div>
                    <div class="auction-card-content">
                        <div id="auction-leaderboard">
                            <div id="auction-leaderboard-rows">
                                <div class="auction-loading-state">
                                    <i class="fas fa-spinner fa-spin"></i>
                                    Loading leaderboard...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bid History -->
                <div class="auction-live-card">
                    <div class="auction-card-header">
                        <h3>
                            <i class="fas fa-history"></i>
                            Bid History
                        </h3>
                    </div>
                    <div class="auction-card-content">
                        <div id="auction-bidHistory" class="auction-bid-history" aria-live="polite" role="log">
                            @foreach($bids as $bid)
                                <div class="auction-bid-entry {{ $bid->user_id === auth()->id() ? 'your-bid' : '' }}">
                                    <div class="auction-bidder-info">
                                        <div class="auction-bidder-name">{{ $bid->user->username }}</div>
                                        <div class="auction-bid-amount">
                                            <i class="fas fa-coins"></i>
                                            {{ number_format($bid->amount) }} GSCoins
                                        </div>
                                    </div>
                                    <div class="auction-bid-time">{{ $bid->created_at->format('M d, H:i') }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bid Modal -->
    <div id="auction-bidModal" class="auction-modal" aria-hidden="true">
        <div class="auction-modal-content" role="dialog" aria-modal="true" aria-labelledby="auction-bidTitle">
            <div class="auction-modal-header">
                <h3 id="auction-bidTitle">
                    <i class="fas fa-gavel"></i>
                    Place Your Bid
                </h3>
                <button class="auction-close-btn" id="auction-closeBidModal" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="auction-bidForm" method="POST" action="{{ route('auction.place-bid', $item->id) }}">
                @csrf

                <div class="auction-form-group">
                    <label for="auction-bidAmount" class="auction-form-label">
                        <i class="fas fa-coins"></i>
                        Bid Amount (GSCoins)
                    </label>
                    <div class="auction-input-with-icon">
                        <i class="fas fa-coins auction-input-icon"></i>
                        <input id="auction-bidAmount" 
                               name="amount" 
                               type="number" 
                               min="{{ ($item->current_bid ?? 0) + 1 }}" 
                               required 
                               placeholder="Enter your bid amount"
                               class="auction-form-input">
                    </div>
                    <div class="auction-input-hint">
                        Minimum bid: {{ ($item->current_bid ?? 0) + 1 }} GSCoins
                    </div>
                </div>

                <!-- Warning / acknowledgment -->
                <div class="auction-warning-box">
                    <div class="auction-warning-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="auction-warning-content">
                        <strong>Important Notice</strong>
                        <p>Placing a bid will lock the entered amount of your GSCoins until you are outbid or win the auction.</p>
                    </div>
                </div>

                <div class="auction-acknowledgment">
                    <label class="auction-checkbox-label">
                        <input type="checkbox" id="auction-ackCheckbox">
                        <span class="auction-checkmark"></span>
                        I understand that this amount will be locked and cannot be used for other purchases.
                    </label>
                </div>

                <div class="auction-modal-actions">
                    <button type="submit" class="auction-confirm-btn" id="auction-confirmBidBtn" disabled>
                        <i class="fas fa-check"></i>
                        Confirm Bid
                    </button>
                    <button type="button" id="auction-cancelBid" class="auction-cancel-btn">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                </div>
            </form>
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

        document.addEventListener('DOMContentLoaded', () => {
            const user = @json(auth()->user());
            const auctionItem = @json($item);
            const auctionId = auctionItem.id;

            const historyBox = document.getElementById('auction-bidHistory');
            const leaderboardRows = document.getElementById('auction-leaderboard-rows');
            const currentBidElement = document.getElementById('auction-current-bid');
            const openBidBtn = document.getElementById('auction-openBidModal');

            const bidModal = document.getElementById('auction-bidModal');
            const closeBidBtn = document.getElementById('auction-closeBidModal');
            const cancelBidBtn = document.getElementById('auction-cancelBid');

            // Cooldown state
            let isOnCooldown = false;
            let cooldownTimer = null;

            // Function to start cooldown
            function startCooldown() {
                isOnCooldown = true;
                const cooldownTime = 5; // 5 seconds
                let timeLeft = cooldownTime;

                // Disable bid button and show cooldown
                if (openBidBtn) {
                    openBidBtn.disabled = true;
                    openBidBtn.classList.add('cooldown');
                    openBidBtn.innerHTML = `<i class="fas fa-clock"></i> Cooldown: ${timeLeft}s`;

                    cooldownTimer = setInterval(() => {
                        timeLeft--;
                        openBidBtn.innerHTML = `<i class="fas fa-clock"></i> Cooldown: ${timeLeft}s`;

                        if (timeLeft <= 0) {
                            clearInterval(cooldownTimer);
                            isOnCooldown = false;
                            openBidBtn.disabled = false;
                            openBidBtn.classList.remove('cooldown');
                            openBidBtn.innerHTML = `<i class="fas fa-gavel"></i> Place Your Bid`;
                        }
                    }, 1000);
                }
            }

            function hideBidModal() { 
                bidModal.classList.remove('active');
                bidModal.setAttribute('aria-hidden','true'); 
            }

            openBidBtn?.addEventListener('click',() => {
                if (isOnCooldown) return;
                
                bidModal.classList.add('active');
                bidModal.setAttribute('aria-hidden','false'); 
                document.getElementById('auction-bidAmount').focus(); 
            });
            
            closeBidBtn?.addEventListener('click', hideBidModal);
            cancelBidBtn?.addEventListener('click', hideBidModal);
            
            window.addEventListener('click', e => { 
                if(e.target === bidModal) hideBidModal(); 
            });

            function formatTime(iso){ 
                return iso ? new Date(iso).toLocaleString(undefined,{month:'short',day:'2-digit',hour:'2-digit',minute:'2-digit'}) : 'just now'; 
            }

            // Bid Acknowledgement
            const ackCheckbox = document.getElementById('auction-ackCheckbox');
            const confirmBidBtn = document.getElementById('auction-confirmBidBtn');

            ackCheckbox?.addEventListener('change', () => {
                confirmBidBtn.disabled = !ackCheckbox.checked;
            });

            function appendSystem(msg){ 
                const div = document.createElement('div'); 
                div.className = 'auction-system-message'; 
                div.innerHTML = `<i class="fas fa-info-circle"></i> ${msg}`; 
                historyBox.appendChild(div); 
                historyBox.scrollTop = historyBox.scrollHeight; 
            }

            function appendBidEntry({username, bid, time, isYou = false}){ 
                if(!username) return;
                
                const wrapper = document.createElement('div'); 
                wrapper.className = `auction-bid-entry ${isYou ? 'your-bid' : ''}`;
                
                const bidDisplay = (bid != null && !isNaN(bid)) ? 
                    `<i class="fas fa-coins"></i>${parseFloat(bid).toLocaleString()} GSCoins` : '';

                wrapper.innerHTML = `
                    <div class="auction-bidder-info">
                        <div class="auction-bidder-name">${username}</div>
                        <div class="auction-bid-amount">${bidDisplay}</div>
                    </div>
                    <div class="auction-bid-time">${formatTime(time)}</div>
                `;
                
                historyBox.appendChild(wrapper); 
                const entries = historyBox.querySelectorAll('.auction-bid-entry');
                if(entries.length > 20) entries[0].remove();
                historyBox.scrollTop = historyBox.scrollHeight; 
            }

            function renderLeaderboard(list){ 
                console.log('🎯 Rendering leaderboard with:', list);
                
                if(!leaderboardRows) {
                    console.error('❌ Leaderboard rows element not found');
                    return;
                }
                
                leaderboardRows.innerHTML = ''; 
                
                if(!Array.isArray(list) || !list.length){ 
                    leaderboardRows.innerHTML = `
                        <div class="auction-empty-state">
                            <i class="fas fa-trophy"></i>
                            <span>No bids yet. Be the first to bid!</span>
                        </div>
                    `; 
                    return; 
                } 
                
                list.forEach((row, i) => {
                    if (!row.username || row.bid == null) {
                        console.warn('⚠️ Invalid leaderboard row:', row);
                        return;
                    }
                    
                    const div = document.createElement('div'); 
                    div.className = 'auction-leaderboard-row'; 
                    
                    const bidValue = `<i class="fas fa-coins" style="color: #ffc107; margin-right: 5px;"></i>${parseFloat(row.bid).toLocaleString()} GSCoins`;
                    const rankClass = i === 0 ? 'auction-rank-first' : i === 1 ? 'auction-rank-second' : i === 2 ? 'auction-rank-third' : '';
                    const rankIcon = i === 0 ? '👑' : i === 1 ? '🥈' : i === 2 ? '🥉' : `#${i+1}`;

                    div.innerHTML = `
                        <div class="auction-rank ${rankClass}">${rankIcon}</div>
                        <div class="auction-leaderboard-user">${row.username}</div>
                        <div class="auction-leaderboard-bid">${bidValue}</div>
                    `; 
                    
                    leaderboardRows.appendChild(div);
                });
                
                console.log('✅ Leaderboard rendered successfully');
            }

            // Socket connection
            let socket = window.__auction_socket || io('http://localhost:3000');
            window.__auction_socket = socket;

            socket.on('connect', () => {
                socket.emit('auction:join', {
                    auctionId,
                    username: user?.username || 'Guest',
                    userId: user?.id || null
                });
                
                fetch(`/auctions/${auctionId}/leaderboard`)
                    .then(r => r.json())
                    .then(renderLeaderboard)
                    .catch(() => renderLeaderboard([]));
            });

            // System messages
            socket.on('auction:userJoined', ({username}) => 
                appendSystem(`${username} has entered the auction room`));
                
            socket.on('auction:userLeft', ({username}) => 
                appendSystem(`${username} has left the auction room`));

            // Bid updates
            socket.on('auction:bidUpdated', ({ newBid, bidderName, time }) => {
                currentBidElement.textContent = (newBid != null && !isNaN(newBid)) 
                    ? parseFloat(newBid).toLocaleString() 
                    : '0';

                appendBidEntry({
                    username: bidderName,
                    bid: newBid,
                    time,
                    isYou: user?.username === bidderName
                });

                fetch(`/auctions/${auctionId}/leaderboard`)
                    .then(r => r.json())
                    .then(renderLeaderboard)
                    .catch(() => renderLeaderboard([]));
            });

            socket.on('auction:bidHistory', (arr) => {
                if(!Array.isArray(arr) || !arr.length) return;
                
                const existing = Array.from(historyBox.querySelectorAll('.auction-bid-entry'))
                    .map(e => e.querySelector('.auction-bidder-name').textContent + 
                          e.querySelector('.auction-bid-amount').textContent);
                          
                arr.slice().reverse().forEach(b => {
                    const id = b.username + (b.bid || '');
                    if(!existing.includes(id)) {
                        appendBidEntry({
                            username: b.username,
                            bid: b.bid,
                            time: b.time,
                            isYou: user?.username === b.username
                        });
                    }
                });
            });

            // Auction ended congratulations broadcast
            socket.on('auction:ended', ({ auctionId, winnerName, winningBid, message }) => {
                console.log('📣 [auction:ended] Event received!');
                console.log('➡️ Auction ID:', auctionId);
                console.log('🏆 Winner:', winnerName);
                console.log('💰 Winning Bid:', winningBid);
                console.log('📝 Custom Message:', message);

                const formattedBid = parseFloat(winningBid).toLocaleString();
                const displayMessage = message || `
                    🎉 <strong>Congratulations ${winnerName}</strong>! 
                    You won this auction with a bid of ${formattedBid} GSCoins!
                `;

                // Add system message to bid history
                const div = document.createElement('div');
                div.className = 'auction-system-message auction-ended-msg';
                div.innerHTML = displayMessage;

                const historyBox = document.getElementById('auction-bidHistory');
                if (historyBox) {
                    console.log('📦 Appending auction-ended message to bid history...');
                    historyBox.appendChild(div);
                    historyBox.scrollTop = historyBox.scrollHeight;
                }

                // Update auction badge
                const badge = document.querySelector('.auction-status-badge');
                if (badge) {
                    console.log('🏷️ Updating auction badge to "Ended"...');
                    badge.textContent = 'Auction Ended';
                    badge.classList.remove('active');
                    badge.classList.add('ended');
                }

                // Disable bid button and show winner announcement
                const bidBtn = document.getElementById('auction-openBidModal');
                const bidActions = document.querySelector('.auction-bid-actions');
                
                if (bidBtn) {
                    bidBtn.style.display = 'none';
                }
                
                if (bidActions) {
                    bidActions.innerHTML = `
                        <div class="auction-ended">
                            <i class="fas fa-flag-checkered"></i>
                            <span>This auction has ended. No further bids can be placed.</span>
                        </div>
                    `;
                }

                // Add winner announcement above bid actions
                const bidSection = document.querySelector('.auction-bid-section');
                const existingWinnerAnnouncement = document.querySelector('.auction-winner-announcement');
                
                if (bidSection && !existingWinnerAnnouncement) {
                    const winnerAnnouncement = document.createElement('div');
                    winnerAnnouncement.className = 'auction-winner-announcement';
                    winnerAnnouncement.innerHTML = `
                        <div class="auction-winner-badge">
                            <i class="fas fa-trophy"></i>
                            Auction Winner
                        </div>
                        <div class="auction-winner-message">
                            ${displayMessage}
                        </div>
                    `;
                    
                    // Insert before bid actions
                    bidSection.insertBefore(winnerAnnouncement, bidActions);
                }

                // Celebration overlay
                const overlay = document.createElement('div');
                overlay.className = 'auction-overlay';
                overlay.innerHTML = `<div class="auction-overlay-text">${displayMessage}</div>`;
                document.body.appendChild(overlay);

                setTimeout(() => {
                    overlay.remove();
                }, 6000);
            });

            // Auction Finished. Reloads View
            socket.on('auction_finished', ({ auctionId }) => {
                console.log(`🏁 Auction ${auctionId} finished, reloading page...`);
                window.location.reload();
            });

            const bidForm = document.getElementById('auction-bidForm');
            bidForm?.addEventListener('submit', async e => {
                e.preventDefault();
                
                if (isOnCooldown) {
                    alert('Please wait for the cooldown to finish before placing another bid.');
                    return;
                }

                const amount = parseFloat(document.getElementById('auction-bidAmount').value);
                if(!amount || amount <= 0) return alert('Enter a valid amount');
                
                const token = document.querySelector('meta[name="csrf-token"]').content;

                console.log('🔍 === BID SUBMISSION DEBUG ===');
                console.log('Amount:', amount);
                console.log('CSRF Token:', token);
                console.log('URL:', bidForm.action);

                try {
                    const res = await fetch(bidForm.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({amount})
                    });
                    
                    console.log('📨 Response received');
                    console.log('Status:', res.status, res.statusText);
                    
                    // Get the raw response text first
                    const responseText = await res.text();
                    console.log('Response length:', responseText.length);
                    console.log('Response preview (first 200 chars):', responseText.substring(0, 200));
                    
                    // Check if it's HTML (error) or JSON
                    let data;
                    try {
                        data = JSON.parse(responseText);
                        console.log('✅ JSON parsed successfully:', data);
                    } catch (parseError) {
                        console.error('❌ JSON parse failed - server returned HTML:', parseError);
                        console.error('Full HTML response:', responseText);
                        
                        // Check if it's a CSRF token mismatch
                        if (responseText.includes('CSRF token mismatch')) {
                            alert('CSRF token error. Please refresh the page and try again.');
                        } else if (responseText.includes('419 Page Expired')) {
                            alert('Session expired. Please refresh the page and try again.');
                        } else {
                            alert('Server returned an error page. Check console for details.');
                        }
                        return;
                    }
                    
                    if(!res.ok || !data.success) {
                        console.error('❌ Bid failed:', data.message);
                        return alert(data.message || 'Failed to place bid');
                    }

                    console.log('🎉 Bid successful!', data);

                    // Update current bid display
                    currentBidElement.textContent = parseFloat(data.amount).toLocaleString();
                    
                    // Emit socket event
                    socket.emit('auction:placeBid', {
                        auctionId,
                        newBid: data.amount,
                        bidderName: data.username,
                        userId: user?.id,
                        time: data.time ?? new Date().toISOString()
                    });
                    
                    // Start cooldown
                    startCooldown();
                    
                    // Reset form and close modal
                    bidForm.reset();
                    ackCheckbox.checked = false;
                    confirmBidBtn.disabled = true;
                    hideBidModal();
                    
                } catch(err) { 
                    console.error('❌ Network error:', err); 
                    alert('Network error: ' + err.message); 
                }
            });
        });
    </script>
</body>
</html>