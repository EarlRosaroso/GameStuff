<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications - GameStuff</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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

        /* Main layout container */
        .page-wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            gap: 20px;
        }

        /* Page Wrapper Container */
        .page-wrapper-container {
            width: 100%;
            max-width: 1300px;
            margin: 0 auto;
        }

        /* Content area that gets centered */
        .content-center {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            flex: 1;
            width: 100%;
        }

        /* Animated background elements */
        .bg-elements {
            position: fixed;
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

        .notifications-page-container {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            border: 1px solid var(--border);
            animation: slideUp 0.6s ease;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }

        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(30px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Notifications Page Header */
        .notifications-page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 30px;
            position: relative;
            overflow: hidden;
        }

        .notifications-page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,100 L100,0 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .page-header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 2;
        }

        .page-header-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header-icon {
            font-size: 2.5rem;
            color: white;
            width: 70px;
            height: 70px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .page-title-text h1 {
            font-family: 'Torus', sans-serif;
            font-size: 2.2rem;
            font-weight: 700;
            color: white;
            margin-bottom: 5px;
            letter-spacing: -0.5px;
        }

        .page-title-text p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 1rem;
            margin: 0;
        }

        .page-header-actions {
            display: flex;
            gap: 12px;
        }

        .page-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
        }

        .page-btn-primary {
            background: var(--accent);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .page-btn-primary:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .page-btn-secondary {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .page-btn-secondary:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }

        /* Filters Section */
        .page-filters-section {
            background: var(--card-bg-light);
            padding: 20px 30px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .page-filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
        }

        .page-filter-btn {
            padding: 10px 18px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .page-filter-btn:hover {
            background: var(--card-bg-light);
            border-color: var(--primary);
        }

        .page-filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Notifications Main Content */
        .notifications-page-main {
            padding: 30px;
        }

        .notifications-page-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        /* Notification Item Layout */
        .page-notification-item {
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            transition: var(--transition);
            position: relative;
        }

        .page-notification-item::before {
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

        .page-notification-item:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow);
            border-color: var(--primary);
        }

        .page-notification-item:hover::before {
            opacity: 1;
        }

        .page-notification-item.unread {
            border-left: 4px solid var(--primary);
        }

        .page-notification-link {
            display: block;
            padding: 20px;
            text-decoration: none;
            color: inherit;
            transition: var(--transition);
        }

        .page-notification-link:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        /* Notification header layout */
        .page-notification-header {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 15px;
            position: relative;
        }

        .page-notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .page-icon-message {
            background: rgba(196, 43, 72, 0.15);
            color: var(--primary);
        }

        .page-icon-purchase {
            background: rgba(92, 68, 169, 0.15);
            color: var(--accent);
        }

        .page-icon-auction {
            background: rgba(255, 193, 7, 0.15);
            color: var(--warning);
        }

        .page-icon-success {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }

        .page-icon-report {
            background: rgba(217, 83, 79, 0.15);
            color: var(--danger);
        }

        .page-icon-default {
            background: rgba(168, 168, 179, 0.15);
            color: var(--text-muted);
        }

        /* Notification type and time layout */
        .page-notification-header-content {
            display: flex;
            flex-direction: column;
            flex: 1;
            gap: 8px;
            min-width: 0;
        }

        .page-notification-type-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .page-type-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .page-badge-message {
            background: rgba(196, 43, 72, 0.15);
            color: var(--primary);
        }

        .page-badge-purchase {
            background: rgba(92, 68, 169, 0.15);
            color: var(--accent);
        }

        .page-badge-auction {
            background: rgba(255, 193, 7, 0.15);
            color: var(--warning);
        }

        .page-badge-success {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }

        .page-badge-report {
            background: rgba(217, 83, 79, 0.15);
            color: var(--danger);
        }

        .page-badge-default {
            background: rgba(168, 168, 179, 0.15);
            color: var(--text-muted);
        }

        .page-notification-time-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-notification-time {
            color: var(--text-muted);
            font-size: 0.85rem;
            white-space: nowrap;
        }

        .page-unread-indicator {
            width: 10px;
            height: 10px;
            background: var(--primary);
            border-radius: 50%;
            flex-shrink: 0;
        }

        /* Message content positioned below header */
        .page-notification-content {
            margin-left: 0;
            padding-left: 65px;
        }

        .page-notification-message {
            color: var(--text-light);
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 12px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .page-notification-meta {
            display: flex;
            gap: 15px;
        }

        .page-meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        .page-notification-actions {
            display: flex;
            gap: 10px;
            padding: 0 20px 20px 20px;
            margin-top: 15px;
        }

        .page-action-btn {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            background: transparent;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.8rem;
        }

        .page-action-btn:hover {
            background: var(--card-bg);
            border-color: var(--primary);
            color: var(--primary);
        }

        /* Empty State */
        .page-empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
        }

        .page-empty-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            color: var(--text-muted);
            opacity: 0.5;
        }

        .page-empty-title {
            font-family: 'Torus', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--text);
        }

        .page-empty-description {
            color: var(--text-muted);
            font-size: 1rem;
            line-height: 1.6;
            max-width: 400px;
            margin: 0 auto;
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

/* ===== ENHANCED RESPONSIVE DESIGN ===== */

/* Large Tablets and Small Laptops */
@media (max-width: 1024px) {
    .page-wrapper-container {
        max-width: 95%;
    }
    
    .notifications-page-container {
        max-width: 100%;
    }
    
    .page-filters-section {
        padding: 20px 25px;
    }
}

/* Tablets */
@media (max-width: 768px) {
    body {
        padding: 15px 12px;
    }
    
    .page-wrapper {
        gap: 15px;
    }
    
    .notifications-page-container {
        border-radius: 10px;
    }
    
    .notifications-page-header {
        padding: 25px 20px;
    }
    
    .page-header-content {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .page-header-title {
        flex-direction: row;
        gap: 15px;
        justify-content: center;
    }
    
    .page-header-icon {
        width: 60px;
        height: 60px;
        font-size: 2rem;
    }
    
    .page-title-text h1 {
        font-size: 1.8rem;
    }
    
    .page-title-text p {
        font-size: 0.9rem;
    }
    
    .page-header-actions {
        width: 100%;
        justify-content: center;
    }
    
    .page-btn {
        padding: 10px 18px;
        font-size: 0.9rem;
    }
    
    .page-filters-section {
        padding: 18px 20px;
        justify-content: center;
    }
    
    .page-filter-buttons {
        justify-content: center;
        gap: 6px;
        overflow-x: auto;
        padding-bottom: 5px;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        -ms-overflow-style: none;
        max-width: 100%;
    }
    
    .page-filter-buttons::-webkit-scrollbar {
        display: none;
    }
    
    .page-filter-btn {
        padding: 8px 14px;
        font-size: 0.8rem;
        white-space: nowrap;
        flex-shrink: 0;
        min-width: auto;
    }
    
    .notifications-page-main {
        padding: 25px 20px;
    }
    
    .page-notification-link {
        padding: 18px;
    }
    
    .page-notification-header {
        display: flex;
        flex-direction: row;
        align-items: flex-start;
        gap: 12px;
    }
    
    .page-notification-icon {
        width: 45px;
        height: 45px;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    
    .page-notification-header-content {
        flex: 1;
        min-width: 0;
    }
    
    .page-notification-type-row {
        justify-content: flex-start;
        gap: 8px;
    }
    
    .page-type-badge {
        font-size: 0.7rem;
        padding: 4px 10px;
        flex-shrink: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 70%;
    }
    
    .page-notification-time-row {
        justify-content: flex-start;
        gap: 8px;
    }
    
    .page-notification-time {
        font-size: 0.75rem;
        white-space: nowrap;
        flex-shrink: 0;
    }
    
    .page-unread-indicator {
        display: none;
    }
    
    .page-notification-content {
        padding-left: 57px;
        margin-top: 8px;
    }
    
    .page-notification-message {
        font-size: 0.9rem;
        line-height: 1.4;
        margin-bottom: 10px;
    }
    
    .page-notification-actions {
        padding: 0 18px 18px 18px;
        justify-content: center;
        flex-wrap: wrap;
        margin-top: 12px;
    }
    
    .page-action-btn {
        padding: 8px 14px;
        font-size: 0.85rem;
    }
    
    .page-empty-state {
        padding: 60px 20px;
    }
    
    .page-empty-icon {
        font-size: 3.5rem;
    }
    
    .page-empty-title {
        font-size: 1.3rem;
    }
    
    .page-empty-description {
        font-size: 0.9rem;
    }
}

/* Mobile Phones */
@media (max-width: 640px) {
    body {
        padding: 12px 10px;
    }
    
    .page-wrapper {
        gap: 12px;
    }
    
    .notifications-page-container {
        border-radius: 8px;
    }
    
    .notifications-page-header {
        padding: 20px 15px;
    }
    
    .page-header-title {
        flex-direction: column;
        gap: 12px;
    }
    
    .page-header-icon {
        width: 55px;
        height: 55px;
        font-size: 1.8rem;
    }
    
    .page-title-text h1 {
        font-size: 1.6rem;
    }
    
    .page-header-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .page-btn {
        width: 100%;
        justify-content: center;
        padding: 12px 16px;
    }
    
    .page-filters-section {
        padding: 15px;
        justify-content: center;
    }
    
    .page-filter-buttons {
        justify-content: center;
        gap: 4px;
        padding-bottom: 8px;
        width: 100%;
    }
    
    .page-filter-btn {
        padding: 8px 12px;
        font-size: 0.75rem;
        min-width: 70px;
    }
    
    .notifications-page-main {
        padding: 20px 15px;
    }
    
    .notifications-page-list {
        gap: 12px;
    }
    
    .page-notification-link {
        padding: 16px;
    }
    
    .page-notification-header {
        display: flex;
        flex-direction: row;
        align-items: flex-start;
        gap: 10px;
    }
    
    .page-notification-icon {
        width: 40px;
        height: 40px;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    
    .page-notification-header-content {
        flex: 1;
        min-width: 0;
    }
    
    .page-notification-type-row {
        justify-content: flex-start;
        gap: 6px;
    }
    
    .page-type-badge {
        font-size: 0.65rem;
        padding: 3px 8px;
        flex-shrink: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 60%;
    }
    
    .page-notification-time-row {
        justify-content: flex-start;
        gap: 6px;
    }
    
    .page-notification-time {
        font-size: 0.7rem;
        white-space: nowrap;
        flex-shrink: 0;
    }
    
    .page-notification-content {
        padding-left: 50px;
        margin-top: 8px;
    }
    
    .page-notification-message {
        font-size: 0.85rem;
        line-height: 1.4;
        margin-bottom: 8px;
    }
    
    .page-notification-meta {
        flex-direction: column;
        gap: 8px;
        margin-top: 8px;
    }
    
    .page-meta-item {
        font-size: 0.75rem;
    }
    
    .page-notification-actions {
        flex-direction: column;
        gap: 8px;
        padding: 0 16px 16px 16px;
        margin-top: 12px;
    }
    
    .page-action-btn {
        width: 100%;
        justify-content: center;
        padding: 10px 16px;
    }
    
    .page-empty-state {
        padding: 50px 15px;
    }
    
    .page-empty-icon {
        font-size: 3rem;
    }
    
    .page-empty-title {
        font-size: 1.2rem;
    }
    
    .page-empty-description {
        font-size: 0.85rem;
        max-width: 300px;
    }
}

/* Small Mobile Phones */
@media (max-width: 480px) {
    body {
        padding: 10px 8px;
    }
    
    .notifications-page-header {
        padding: 18px 12px;
    }
    
    .page-header-icon {
        width: 50px;
        height: 50px;
        font-size: 1.6rem;
    }
    
    .page-title-text h1 {
        font-size: 1.4rem;
    }
    
    .page-title-text p {
        font-size: 0.85rem;
    }
    
    .page-filters-section {
        padding: 12px;
        justify-content: center;
    }
    
    .page-filter-buttons {
        justify-content: center;
        gap: 3px;
        width: 100%;
    }
    
    .page-filter-btn {
        padding: 7px 10px;
        font-size: 0.7rem;
        min-width: 65px;
    }
    
    .notifications-page-main {
        padding: 18px 12px;
    }
    
    .page-notification-link {
        padding: 14px;
    }
    
    .page-notification-header {
        display: flex;
        flex-direction: row;
        align-items: flex-start;
        gap: 8px;
    }
    
    .page-notification-icon {
        width: 35px;
        height: 35px;
        font-size: 1rem;
        flex-shrink: 0;
    }
    
    .page-notification-type-row {
        gap: 4px;
    }
    
    .page-type-badge {
        font-size: 0.6rem;
        padding: 2px 6px;
        max-width: 55%;
    }
    
    .page-notification-time {
        font-size: 0.65rem;
    }
    
    .page-notification-content {
        padding-left: 43px;
        margin-top: 6px;
    }
    
    .page-notification-message {
        font-size: 0.8rem;
        margin-bottom: 6px;
    }
    
    .page-notification-meta {
        margin-top: 6px;
    }
    
    .page-empty-state {
        padding: 40px 12px;
    }
    
    .page-empty-icon {
        font-size: 2.5rem;
    }
    
    .page-empty-title {
        font-size: 1.1rem;
    }
    
    .page-empty-description {
        font-size: 0.8rem;
    }
}

/* Very Small Mobile Phones */
@media (max-width: 360px) {
    body {
        padding: 8px 6px;
    }
    
    .notifications-page-header {
        padding: 15px 10px;
    }
    
    .page-header-icon {
        width: 45px;
        height: 45px;
        font-size: 1.4rem;
    }
    
    .page-title-text h1 {
        font-size: 1.3rem;
    }
    
    .notifications-page-main {
        padding: 15px 10px;
    }
    
    .page-notification-link {
        padding: 12px;
    }
    
    .page-notification-header {
        gap: 6px;
    }
    
    .page-notification-icon {
        width: 32px;
        height: 32px;
        font-size: 0.9rem;
    }
    
    .page-type-badge {
        font-size: 0.55rem;
        padding: 2px 4px;
        max-width: 50%;
    }
    
    .page-notification-time {
        font-size: 0.6rem;
    }
    
    .page-notification-content {
        padding-left: 38px;
        margin-top: 6px;
    }
    
    .page-notification-message {
        font-size: 0.75rem;
        margin-bottom: 4px;
    }
    
    .page-notification-meta {
        margin-top: 4px;
    }

    .page-filter-btn {
        padding: 6px 8px;
        font-size: 0.65rem;
        min-width: 60px;
    }
    
    .page-notification-actions {
        padding: 0 12px 12px 12px;
        margin-top: 8px;
    }
}

        /* Animation for notification items */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .page-notification-item {
            animation: fadeIn 0.5s ease forwards;
            opacity: 0;
        }

        .page-notification-item:nth-child(1) { animation-delay: 0.1s; }
        .page-notification-item:nth-child(2) { animation-delay: 0.2s; }
        .page-notification-item:nth-child(3) { animation-delay: 0.3s; }
        .page-notification-item:nth-child(4) { animation-delay: 0.4s; }
        .page-notification-item:nth-child(5) { animation-delay: 0.5s; }
        .page-notification-item:nth-child(6) { animation-delay: 0.6s; }
        .page-notification-item:nth-child(7) { animation-delay: 0.7s; }
        .page-notification-item:nth-child(8) { animation-delay: 0.8s; }
        .page-notification-item:nth-child(9) { animation-delay: 0.9s; }
        .page-notification-item:nth-child(10) { animation-delay: 1.0s; }

        /* Touch device optimizations */
        @media (hover: none) {
            .page-notification-item:hover {
                transform: none;
                box-shadow: none;
            }
            
            .page-notification-item:hover::before {
                opacity: 0;
            }
            
            .page-btn:hover,
            .page-filter-btn:hover,
            .page-action-btn:hover {
                transform: none;
            }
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

    <!-- Main page wrapper container -->
    <div class="page-wrapper-container">
        <!-- Main page wrapper -->
        <div class="page-wrapper">
            <!-- Navigation components at the top -->
            @if(!auth()->user()->is_admin)
                <x-left-navigation />
            @endif
            <x-header />

            <!-- Centered content area -->
            <div class="content-center">
                <div class="notifications-page-container">
                    <!-- Notifications Page Header -->
                    <div class="notifications-page-header">
                        <div class="page-header-content">
                            <div class="page-header-title">
                                <div class="page-header-icon">
                                    <i class="fas fa-bell"></i>
                                </div>
                                <div class="page-title-text">
                                    <h1>Notifications</h1>
                                    @if(auth()->user()->is_admin)
                                        <p>View and manage user reports</p>
                                    @else
                                        <p>Stay updated with your GameStuff activities</p>
                                    @endif
                                </div>
                            </div>
                            <div class="page-header-actions">
                                <button class="page-btn page-btn-primary" onclick="markAllAsRead()">
                                    <i class="fas fa-check-double"></i> Mark All as Read
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Filters Section -->
                    <div class="page-filters-section">
                        <div class="page-filter-buttons">
                            <button class="page-filter-btn active" onclick="filterNotifications('all', event)">All</button>
                            <button class="page-filter-btn" onclick="filterNotifications('unread', event)">Unread</button>
                            
                            @if(!auth()->user()->is_admin)
                                <button class="page-filter-btn" onclick="filterNotifications('message', event)">Messages</button>
                                <button class="page-filter-btn" onclick="filterNotifications('purchase', event)">Purchases</button>
                                <button class="page-filter-btn" onclick="filterNotifications('auction', event)">Auctions</button>
                            @else
                                <button class="page-filter-btn" onclick="filterNotifications('user_report', event)">User Reports</button>
                            @endif
                        </div>
                    </div>

                    <!-- Notifications Main Content -->
                    <div class="notifications-page-main">
                        <div class="notifications-page-list">
                            @if($notifications->isEmpty())
                                <div class="page-empty-state">
                                    <i class="fas fa-bell-slash page-empty-icon"></i>
                                    <h3 class="page-empty-title">No Notifications</h3>
                                    <p class="page-empty-description">
                                        @if(auth()->user()->is_admin)
                                            You're all caught up! No new user reports right now.
                                        @else
                                            You're all caught up! Notifications about your trades, messages, and auctions will appear here.
                                        @endif
                                    </p>
                                </div>
                            @else
                                @foreach($notifications as $n)
                                    @php
                                        $data = is_array($n->data) ? $n->data : json_decode($n->data, true) ?? [];
                                        $link = '#';
                                        $content = $data['message'] ?? 'Notification';
                                        $icon = 'fas fa-bell';
                                        $badgeClass = 'page-badge-default';
                                        $iconClass = 'page-icon-default';
                                        $createdAt = \Carbon\Carbon::parse($n->created_at);
                                        $timeAgo = $createdAt->diffForHumans();
                                        $isUnread = !$n->is_read;

                                        // Determine link, icon, and styling based on notification type
                                        switch($n->type) {
                                            case 'message':
                                                $link = isset($data['from_id']) ? route('user.message', $data['from_id']) : '#';
                                                $icon = 'fas fa-comment';
                                                $badgeClass = 'page-badge-message';
                                                $iconClass = 'page-icon-message';
                                                break;
                                            
                                            case 'purchase':
                                                $link = route('user.market-history');
                                                $icon = 'fas fa-shopping-cart';
                                                $badgeClass = 'page-badge-purchase';
                                                $iconClass = 'page-icon-purchase';
                                                break;
                                            
                                            case 'auction_bid':
                                            case 'auction_outbid':
                                                $link = route('user.view-auction-item', [
                                                    'appid' => $data['appid'] ?? '#',
                                                    'classid' => $data['classid'] ?? '#',
                                                    'instanceid' => $data['instanceid'] ?? '#',
                                                    'assetid' => $data['steam_asset_id'] ?? '#'
                                                ]);
                                                $icon = 'fas fa-gavel';
                                                $badgeClass = 'page-badge-auction';
                                                $iconClass = 'page-icon-auction';
                                                break;
                                            
                                            case 'auction_won':
                                                $itemId = $data['item_id'] ?? $data['id'] ?? '#';
                                                $link = $itemId !== '#' ? route('auction.receive', ['id' => $itemId]) : '#';
                                                $icon = 'fas fa-trophy';
                                                $badgeClass = 'page-badge-success';
                                                $iconClass = 'page-icon-success';
                                                break;
                                            
                                            case 'auction_lost':
                                            case 'auction_closed':
                                            case 'auction_end':
                                            case 'auction_end_seller':
                                                $link = route('user.auction-history');
                                                $icon = 'fas fa-gavel';
                                                $badgeClass = 'page-badge-auction';
                                                $iconClass = 'page-icon-auction';
                                                break;
                                            
                                            case 'auction_purchase':
                                                $link = route('user.auction-history');
                                                $icon = 'fas fa-money-bill-wave';
                                                $badgeClass = 'page-badge-purchase';
                                                $iconClass = 'page-icon-purchase';
                                                break;
                                            
                                            case 'user_report':
                                                $link = route('admin.reports');
                                                $icon = 'fas fa-flag';
                                                $badgeClass = 'page-badge-report';
                                                $iconClass = 'page-icon-report';
                                                break;
                                            
                                            default:
                                                $link = '#';
                                                $icon = 'fas fa-bell';
                                                $badgeClass = 'page-badge-default';
                                                $iconClass = 'page-icon-default';
                                        }

                                        if ($n->type === 'auction_won' && $link === '#') {
                                            $link = route('user.auction-history');
                                        }
                                    @endphp

                                    {{-- ADMIN: Only show user_report type --}}
                                    @if(auth()->user()->is_admin && $n->type !== 'user_report')
                                        @continue
                                    @endif

                                    {{-- USER: Skip user_report notifications --}}
                                    @if(!auth()->user()->is_admin && $n->type === 'user_report')
                                        @continue
                                    @endif

                                    <div class="page-notification-item {{ $isUnread ? 'unread' : '' }}" data-type="{{ $n->type }}" data-notification-id="{{ $n->id }}">
                                        <a href="{{ $link }}" class="page-notification-link" onclick="handleNotificationClick('{{ $n->id }}', event)">
                                            <div class="page-notification-header">
                                                <div class="page-notification-icon {{ $iconClass }}">
                                                    <i class="{{ $icon }}"></i>
                                                </div>
                                                <div class="page-notification-header-content">
                                                    <div class="page-notification-type-row">
                                                        <span class="page-type-badge {{ $badgeClass }}">
                                                            {{ strtoupper(str_replace('_',' ',$n->type)) }}
                                                        </span>
                                                        @if($isUnread)
                                                            <div class="page-unread-indicator"></div>
                                                        @endif
                                                    </div>
                                                    <div class="page-notification-time-row">
                                                        <span class="page-notification-time">{{ $timeAgo }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="page-notification-content">
                                                <div class="page-notification-message">{{ $content }}</div>
                                                <div class="page-notification-meta">
                                                    <span class="page-meta-item">
                                                        <i class="fas fa-clock"></i>
                                                        {{ $createdAt->format('M j, Y g:i A') }}
                                                    </span>
                                                </div>
                                            </div>
                                        </a>
                                        <div class="page-notification-actions">
                                            @if($isUnread)
                                                <button class="page-action-btn" onclick="markAsRead('{{ $n->id }}', event)">
                                                    <i class="fas fa-check"></i> Mark as Read
                                                </button>
                                            @endif
                                            <button class="page-action-btn" onclick="deleteNotification('{{ $n->id }}', event)">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>

                        <!-- Filter-specific empty state -->
                        <div id="filterEmptyState" class="page-empty-state" style="display:none;">
                            <i class="fas fa-info-circle page-empty-icon"></i>
                            <h3 class="page-empty-title">No Results</h3>
                            <p class="page-empty-description">There are no notifications matching your filter.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Your existing JavaScript remains unchanged
        function handleNotificationClick(notificationId, event) {
            const notificationItem = document.querySelector(`[data-notification-id="${notificationId}"]`);
            
            if (notificationItem && notificationItem.classList.contains('unread')) {
                markAsReadBackground(notificationId);
            }
        }

        function markAsReadBackground(notificationId) {
            fetch(`/notifications/read/${notificationId}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const item = document.querySelector(`[data-notification-id="${notificationId}"]`);
                    if (item && item.classList.contains('unread')) {
                        item.classList.remove('unread');
                        const indicator = item.querySelector('.page-unread-indicator');
                        if (indicator) indicator.remove();
                        
                        const actions = item.querySelector('.page-notification-actions');
                        const markAsReadBtn = actions.querySelector('button:first-child');
                        if (markAsReadBtn) markAsReadBtn.remove();
                    }
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function markAsRead(notificationId, event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            fetch(`/notifications/read/${notificationId}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const item = document.querySelector(`[data-notification-id="${notificationId}"]`);
                    if (item) {
                        item.classList.remove('unread');
                        const indicator = item.querySelector('.page-unread-indicator');
                        if (indicator) indicator.remove();
                        
                        const actions = item.querySelector('.page-notification-actions');
                        const markAsReadBtn = actions.querySelector('button:first-child');
                        if (markAsReadBtn) markAsReadBtn.remove();
                    }
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function markAllAsRead() {
            if (!confirm('Mark all notifications as read?')) return;
            
            fetch('/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelectorAll('.page-notification-item.unread').forEach(item => {
                        item.classList.remove('unread');
                        const indicator = item.querySelector('.page-unread-indicator');
                        if (indicator) indicator.remove();
                        
                        const actions = item.querySelector('.page-notification-actions');
                        const markAsReadBtn = actions.querySelector('button:first-child');
                        if (markAsReadBtn) markAsReadBtn.remove();
                    });
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function deleteNotification(notificationId, event) {
            event.preventDefault();
            event.stopPropagation();
            
            if (!confirm('Delete this notification?')) return;
            
            fetch(`/notifications/delete/${notificationId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    event.target.closest('.page-notification-item').remove();
                    
                    if (document.querySelectorAll('.page-notification-item').length === 0) {
                        location.reload();
                    }
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function filterNotifications(type, ev) {
            const buttons = document.querySelectorAll('.page-filter-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            if (ev && ev.target) {
                ev.target.classList.add('active');
            } else {
                const fallbackBtn = Array.from(buttons).find(b => b.getAttribute('onclick') && b.getAttribute('onclick').includes("'" + type + "'"));
                if (fallbackBtn) fallbackBtn.classList.add('active');
            }

            const items = Array.from(document.querySelectorAll('.page-notification-item'));
            let visibleCount = 0;

            items.forEach(item => {
                let show = false;
                switch(type) {
                    case 'all':
                        show = true;
                        break;
                    case 'unread':
                        show = item.classList.contains('unread');
                        break;
                    case 'message':
                        show = item.dataset.type === 'message';
                        break;
                    case 'purchase':
                        show = item.dataset.type === 'purchase';
                        break;
                    case 'auction':
                        const auctionTypes = ['auction_bid', 'auction_outbid', 'auction_won', 'auction_lost', 'auction_closed', 'auction_end', 'auction_end_seller', 'auction_purchase'];
                        show = auctionTypes.includes(item.dataset.type);
                        break;
                    case 'user_report':
                        show = item.dataset.type === 'user_report';
                        break;
                }

                item.style.display = show ? 'block' : 'none';
                if (show) visibleCount++;
            });

            const emptyState = document.getElementById('filterEmptyState');
            if (!emptyState) return;

            if (visibleCount === 0) {
                let title = 'No Results';
                let desc = 'There are no notifications matching your filter.';
                let iconClass = 'fas fa-info-circle';

                switch(type) {
                    case 'all':
                        title = 'No Notifications';
                        desc = 'You have no notifications.';
                        iconClass = 'fas fa-bell-slash';
                        break;
                    case 'unread':
                        title = 'No Unread Notifications';
                        desc = 'You have read all notifications.';
                        iconClass = 'fas fa-check-circle';
                        break;
                    case 'message':
                        title = 'No Message Notifications';
                        desc = 'You have no message notifications right now.';
                        iconClass = 'fas fa-comment-slash';
                        break;
                    case 'purchase':
                        title = 'No Purchase Notifications';
                        desc = 'There are no purchase notifications to show.';
                        iconClass = 'fas fa-shopping-basket';
                        break;
                    case 'auction':
                        title = 'No Auction Notifications';
                        desc = 'There are no auction-related notifications right now.';
                        iconClass = 'fas fa-gavel';
                        break;
                    case 'user_report':
                        title = 'No User Reports';
                        desc = 'There are no user reports to review.';
                        iconClass = 'fas fa-flag';
                        break;
                }

                const iconEl = emptyState.querySelector('.page-empty-icon');
                if (iconEl) {
                    iconEl.className = iconEl.className.split(' ')[0] + ' ' + iconClass + ' page-empty-icon';
                }
                const titleEl = emptyState.querySelector('.page-empty-title');
                if (titleEl) titleEl.textContent = title;
                const descEl = emptyState.querySelector('.page-empty-description');
                if (descEl) descEl.textContent = desc;

                emptyState.style.display = 'block';
            } else {
                emptyState.style.display = 'none';
            }
        }
    </script>
</body>
</html>