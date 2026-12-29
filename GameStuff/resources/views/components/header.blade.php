<!-- resources/views/components/header.blade.php -->
<style>
    /* Header Section */
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        padding: 20px 0;
        border-bottom: 1px solid var(--border);
        margin-top: -10px;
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
        text-decoration: none;
    }

    .logo i {
        font-size: 2rem;
    }
    /* MODAL STYLES - Exact copy from profile page */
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

    /* Center content for informational and warning modals (e.g., logout/steam prompts) */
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

    .hidden {
        display: none !important;
    }

    /* Mobile responsive modals */
    @media (max-width: 768px) {
        .modal-content {
            padding: 28px;
        }

        .modal-buttons {
            flex-direction: column;
        }
    }

    @media (max-width: 480px) {
        .modal-content {
            padding: 20px;
        }
    }
    /* Profile Dropdown */
    .profile-container {
        position: relative;
    }

    .profile-circle {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        overflow: hidden;
        cursor: pointer;
        border: 2px solid var(--accent);
        transition: var(--transition);
        flex-shrink: 0;
    }

    .profile-circle:hover {
        transform: scale(1.08);
        box-shadow: 0 0 16px rgba(92, 68, 169, 0.3);
    }

    .profile-circle img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .profile-dropdown {
        position: absolute;
        top: 75px;
        right: 0;
        width: 200px;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow-lg);
        z-index: 100;
        overflow: hidden;
        display: none;
    }

    .profile-dropdown.show {
        display: block;
    }

    .profile-dropdown-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 18px;
        color: var(--text-light);
        text-decoration: none;
        transition: var(--transition);
        border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        cursor: pointer;
    }

    .profile-dropdown-item:last-child {
        border-bottom: none;
    }

    .profile-dropdown-item:hover {
        background: rgba(196, 43, 72, 0.1);
        color: var(--primary);
    }

    .profile-dropdown-item i {
        width: 18px;
        text-align: center;
    }

    /* Placeholder shown when user has no profile image */
    .profile-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, rgba(92,68,169,0.08), rgba(196,43,72,0.04));
        color: var(--text-light);
        font-size: 1.1rem;
        font-weight: 600;
        border-radius: 50%;
    }

    .profile-placeholder i {
        font-size: 1.25rem;
        color: var(--text-muted);
    }

    .user-controls {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .button-group {
        display: flex;
        gap: 12px;
    }

    .gs-coins-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        color: white;
        border: none;
        border-radius: var(--radius);
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        font-size: 0.9rem;
        box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
    }

    .gs-coins-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
    }

    .locked-gscoins-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        background: var(--card-bg-light);
        color: var(--text-light);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        font-weight: 600;
        cursor: not-allowed;
        transition: var(--transition);
        opacity: 0.7;
        font-size: 0.9rem;
    }

    .notification-container {
        position: relative;
    }

    .notification-btn {
        position: relative;
        width: 48px;
        height: 48px;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: 50%;
        color: var(--text-light);
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
    }

    .notification-btn:hover {
        background: var(--card-bg-light);
        border-color: var(--primary);
        color: var(--primary);
    }

    .notification-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: var(--danger);
        color: white;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        font-size: 0.7rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        border: 2px solid var(--dark-bg);
    }

    .notification-dropdown {
        position: absolute;
        top: 60px;
        right: 0;
        width: 360px;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow-lg);
        z-index: 100;
        overflow: hidden;
        display: none;
    }

    .notification-dropdown.show {
        display: block;
    }

    .notification-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 18px 20px;
        border-bottom: 1px solid var(--border);
    }

    .notification-title {
        font-size: 1rem;
        color: var(--text-light);
        font-weight: 600;
    }

    .notification-link {
        color: var(--text-light);
        text-decoration: none;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 12px;
        border-radius: var(--radius-sm);
        border: 1px solid transparent;
        font-weight: 600;
        position: relative;
    }

    .notification-link:hover {
        color: var(--primary);
        background: rgba(196, 43, 72, 0.1);
        border-color: var(--primary);
        transform: translateY(-1px);
    }

    /* Enhanced notification link with arrow indicator */
    .notification-link::after {
        content: "➔";
        font-size: 0.9rem;
        opacity: 0.7;
        transition: var(--transition);
    }

    .notification-link:hover::after {
        opacity: 1;
        transform: translateX(2px);
    }

    .mark-all-read {
        background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        border: none;
        color: white;
        cursor: pointer;
        font-size: 0.8rem;
        transition: var(--transition);
        font-weight: 600;
        padding: 8px 16px;
        border-radius: var(--radius-sm);
        box-shadow: 0 2px 8px rgba(92, 68, 169, 0.3);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .mark-all-read:hover {
        background: var(--accent-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(92, 68, 169, 0.4);
    }

    .mark-all-read:disabled {
        background: var(--card-bg-light);
        color: var(--text-muted);
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    .notification-list {
        max-height: 320px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .notification-list::-webkit-scrollbar {
        width: 6px;
    }

    .notification-list::-webkit-scrollbar-track {
        background: var(--dark-bg);
    }

    .notification-list::-webkit-scrollbar-thumb {
        background: var(--border);
        border-radius: 3px;
    }

    .notification-list::-webkit-scrollbar-thumb:hover {
        background: var(--primary);
    }

    .notification-item {
        padding: 14px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        transition: var(--transition);
        position: relative;
    }

    .notification-item:hover {
        background: rgba(196, 43, 72, 0.05);
    }

    .notification-item > * {
        max-width: 100%;
        overflow: hidden;
    }

    .notification-type {
        font-size: 0.65rem;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 6px;
        padding: 3px 8px;
        border-radius: 4px;
        display: inline-block;
        letter-spacing: 0.5px;
    }

    .notification-type.message {
        background: rgba(196, 43, 72, 0.15);
        color: var(--primary);
    }

    .notification-type.purchase {
        background: rgba(92, 68, 169, 0.15);
        color: var(--accent);
    }

    .notification-type.auction_bid,
    .notification-type.auction_outbid,
    .notification-type.auction_closed,
    .notification-type.auction_won,
    .notification-type.auction_lost,
    .notification-type.auction_end,
    .notification-type.auction_end_seller {
        background: rgba(255, 193, 7, 0.15);
        color: var(--warning);
    }

    /* Enhanced Notification Styles */
    .notification-content {
        font-size: 0.9rem;
        color: var(--text);
        line-height: 1.4;
        /* Limit text to 3 lines max */
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        max-height: 4.2em; /* 3 lines * 1.4 line-height */
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    .notification-time {
        font-size: 0.8rem;
        color: var(--text-muted);
        margin-top: 4px;
    }

    .no-notifications {
        padding: 32px 20px;
        text-align: center;
        color: var(--text-muted);
    }

    .notif-link {
        text-decoration: none;
        color: inherit;
        display: block;
        width: 100%;
    }

    /* Mobile Responsive Notification Dropdown */
    @media (max-width: 768px) {
        .notification-dropdown {
            position: fixed;
            top: 80px !important;
            right: 10px !important;
            left: 10px !important;
            width: calc(100vw - 20px) !important;
            max-width: calc(100vw - 20px) !important;
            max-height: 70vh;
            z-index: 1000;
        }

        .notification-list {
            max-height: 60vh;
        }

        .notification-content {
            -webkit-line-clamp: 2; /* Show only 2 lines on mobile */
            max-height: 2.8em; /* 2 lines * 1.4 line-height */
            font-size: 0.85rem;
        }

        .notification-item {
            padding: 12px 15px;
        }

        .notification-header {
            padding: 15px;
            flex-direction: column;
            gap: 12px;
            align-items: flex-start;
        }

        .notification-header .notification-title {
            width: 100%;
            text-align: center;
        }

        .mark-all-read {
            width: 100%;
            justify-content: center;
        }

        /* Adjust header for mobile */
        .header {
            position: relative;
            z-index: 100;
            flex-direction: column;
            gap: 20px;
            text-align: center;
        }

        .user-controls {
            position: static;
            justify-content: center;
            width: 100%;
        }

        .notification-container {
            position: static;
        }
    }

    @media (max-width: 480px) {
        .notification-dropdown {
            top: 70px !important;
            right: 5px !important;
            left: 5px !important;
            width: calc(100vw - 10px) !important;
        }

        .notification-content {
            -webkit-line-clamp: 2;
            font-size: 0.8rem;
        }

        .notification-type {
            font-size: 0.6rem;
        }

        .notification-time {
            font-size: 0.75rem;
        }

        .user-controls {
            flex-direction: column;
            width: 100%;
        }
    }
 </style>
    <div class="header">
        <div class="logo-section">
            <a class="logo" href="{{ auth()->user()->is_admin ? route('admin.dashboard') : route('user.dashboard') }}">
                <i class="fas fa-gamepad"></i>
                <span>GameStuff</span>
            </a>
        </div>

    <div class="user-controls">
    @unless(auth()->user()->is_admin)
    <div class="button-group">
        <button class="gs-coins-btn" onclick="window.location='{{ route('topup.page') }}'">
            <i class="fas fa-coins"></i>
            {{ number_format(auth()->user()->gs_coins ?? 0) }} GSCoins
        </button>

        <button class="locked-gscoins-btn" disabled title="Coins locked in active bids">
            <i class="fas fa-lock"></i>
            {{ number_format(auth()->user()->locked_gscoins ?? 0) }} Locked
        </button>
    </div>
    @endunless

    @unless(auth()->user()->is_admin)
        <!-- Notification Container -->
        <div class="notification-container">
            <button class="notification-btn" id="messagesDropdownBtn">
                <i class="fas fa-bell"></i>
                <span class="notification-badge hidden" id="notif-count">0</span>
            </button>
            
            <div class="notification-dropdown" id="notif-list">
                <div class="notification-header">
                    <h3 class="notification-title">
                        <a href="{{ route('user.notifications') }}" class="notification-link" title="View all notifications">
                            <i class="fas fa-bell"></i>
                            Notifications
                        </a>
                    </h3>
                    <button class="mark-all-read" id="markAllRead" title="Mark all notifications as read">
                        <i class="fas fa-check-double"></i>
                        Mark all as read
                    </button>
                </div>
                <div class="notification-list">
                    <div class="text-center no-notifications">Loading notifications...</div>
                </div>
            </div>
        </div>
    @endunless

        <!-- Profile Circle with Dropdown -->
        <div class="profile-container">
            <div class="profile-circle" id="profileDropdownBtn">
                @if(auth()->user()->profile?->profile_picture)
                    <img 
                        src="{{ asset('storage/' . auth()->user()->profile->profile_picture) }}" 
                        alt="Profile"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="profile-placeholder" style="display: none;">
                        <i class="fas fa-user"></i>
                    </div>
                @else
                    <div class="profile-placeholder">
                        <i class="fas fa-user"></i>
                    </div>
                @endif
            </div>
            
            <!-- Profile Dropdown Menu -->
            <div class="profile-dropdown" id="profileDropdown">
                @unless(auth()->user()->is_admin)
                    <a href="{{ route('user.profile') }}" class="profile-dropdown-item">
                        <i class="fas fa-user"></i>
                        <span>View Profile</span>
                    </a>
                @endunless
                <div class="profile-dropdown-item" id="profileLogoutBtn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="modal hidden">
    <div class="modal-content modal-warning">
        <div class="modal-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h3 class="modal-title">Confirm Logout</h3>
        <p>Are you sure you want to log out of your account?</p>
        <div class="modal-buttons">
            <button class="modal-btn primary" onclick="confirmLogout()">
                <i class="fas fa-check"></i> Yes, Logout
            </button>
            <button class="modal-btn secondary" onclick="closeLogoutModal()">
                <i class="fas fa-times"></i> Cancel
            </button>
        </div>
    </div>
</div>

<!-- Logout Form (hidden) -->
<form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
    @csrf
</form>

@include('components.header-script')
