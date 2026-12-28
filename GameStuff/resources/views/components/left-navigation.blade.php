<!-- resources/views/components/left-navigation.blade.php -->
<div class="left-navigation-container">
    <!-- Hover trigger area on the left edge -->
    <div class="nav-hover-trigger">
        <div class="nav-indicator">
            <i class="fas fa-chevron-right"></i>
        </div>
    </div>

    <!-- Hidden navigation that slides in -->
    <div class="left-navigation hidden-nav">
        <div class="nav-section">
            <div class="nav-header">
                <div class="logo-section">
                    <a class="logo" href="{{ route('user.dashboard') }}">
                        <i class="fas fa-gamepad"></i>
                        <span>GameStuff</span>
                    </a>
                </div>
                <div class="nav-subtitle">Manage your items & activities</div>
                <button class="nav-close-btn" onclick="hideNavigation()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="nav-menu">
                <button class="nav-item" onclick="handleListItemClick()">
                    <div class="nav-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <div class="nav-content">
                        <div class="nav-label">List Item</div>
                        <div class="nav-description">Sell your items</div>
                    </div>
                </button>

                <a href="{{ route('user.market-listings') }}" class="nav-item">
                    <div class="nav-icon">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="nav-content">
                        <div class="nav-label">Market Listings</div>
                        <div class="nav-description">Your listed items</div>
                    </div>
                </a>

                <a href="{{ route('user.auction-listings') }}" class="nav-item">
                    <div class="nav-icon">
                        <i class="fas fa-gavel"></i>
                    </div>
                    <div class="nav-content">
                        <div class="nav-label">Auction Listings</div>
                        <div class="nav-description">Your auction items</div>
                    </div>
                </a>

                <a href="{{ route('user.market-history') }}" class="nav-item">
                    <div class="nav-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="nav-content">
                        <div class="nav-label">Market History</div>
                        <div class="nav-description">Purchase & sales</div>
                    </div>
                </a>

                <a href="{{ route('user.auction-history') }}" class="nav-item">
                    <div class="nav-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="nav-content">
                        <div class="nav-label">Auction History</div>
                        <div class="nav-description">Bid history & results</div>
                    </div>
                </a>

                <a href="{{ route('reports.index') }}" class="nav-item">
                    <div class="nav-icon">
                        <i class="fas fa-flag"></i>
                    </div>
                    <div class="nav-content">
                        <div class="nav-label">Reports</div>
                        <div class="nav-description">Manage reports</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
    .left-navigation-container {
        position: relative;
    }

    /* Hover trigger area - invisible strip on left edge */
    .nav-hover-trigger {
        position: fixed;
        left: 0;
        top: 0;
        bottom: 0;
        width: 20px;
        z-index: 9998;
        cursor: pointer;
        background: transparent;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
    }

    .nav-hover-trigger:hover {
        background: rgba(196, 43, 72, 0.1);
        width: 25px;
    }

    /* Navigation indicator arrow */
    .nav-indicator {
        position: absolute;
        left: 2px;
        top: 50%;
        transform: translateY(-50%);
        width: 16px;
        height: 30px;
        background: transparent;
        border-radius: 0 4px 4px 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 0.7rem;
        transition: all 0.3s ease;
        opacity: 0.7;
    }

    .nav-hover-trigger:hover .nav-indicator {
        opacity: 1;
        left: 0;
        width: 18px;
        color: white;
        background: var(--primary);
    }

    /* Hidden navigation that slides in */
    .hidden-nav {
        position: fixed;
        left: -320px;
        top: 0;
        bottom: 0;
        width: 300px;
        background: var(--card-bg);
        border-right: 1px solid var(--border);
        box-shadow: var(--shadow-lg);
        z-index: 9999;
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        overflow-y: auto;
        overflow-x: hidden;
        opacity: 0;
    }

    /* Show navigation when hovering on trigger */
    .nav-hover-trigger:hover + .hidden-nav,
    .hidden-nav:hover {
        left: 0;
        opacity: 1;
    }

    /* Keep navigation visible when hovering over it */
    .hidden-nav:hover {
        left: 0;
        opacity: 1;
    }

    /* Navigation content styles */
    .hidden-nav .left-navigation {
        width: 100%;
        height: 100%;
        border-radius: 0;
        border: none;
        position: static;
        box-shadow: none;
    }

    .hidden-nav .nav-section {
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        padding-top: 0;
        margin-top: 0;
    }

    .hidden-nav .nav-header {
        border-radius: 0;
        padding: 0 20px 15px;
        background: linear-gradient(135deg, var(--card-bg) 0%, var(--card-bg-light) 100%);
        border-bottom: 1px solid var(--border);
        position: relative;
        overflow: hidden;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
    }

    .hidden-nav .nav-header::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--primary), var(--accent));
    }

    .hidden-nav .nav-title {
        font-family: 'Torus', sans-serif;
        font-size: 1.3rem;
        font-weight: 700;
        margin-bottom: 5px;
        color: var(--text);
        letter-spacing: -0.3px;
        line-height: 1.2;
    }

    .hidden-nav .nav-subtitle {
        font-size: 0.8rem;
        color: var(--text-muted);
        line-height: 1.3;
        margin-bottom: 10px;
    }

    .hidden-nav .nav-menu {
        padding: 15px 0;
        flex: 1;
        overflow-y: auto;
    }

    .hidden-nav .nav-item {
        display: flex;
        align-items: center;
        padding: 14px 20px;
        margin: 0 10px 6px;
        border-radius: var(--radius);
        transition: all 0.3s ease;
        text-decoration: none;
        color: var(--text-light);
        border: 1px solid transparent;
        cursor: pointer;
        background: transparent;
        width: calc(100% - 20px);
    }

    .hidden-nav .nav-item:hover {
        background: var(--card-bg-light);
        transform: translateX(8px);
        border-color: var(--primary);
        box-shadow: var(--shadow);
    }

    .hidden-nav .nav-icon {
        width: 40px;
        height: 40px;
        font-size: 1rem;
        background: var(--card-bg-light);
        border-radius: var(--radius-sm);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        transition: var(--transition);
        color: var(--primary);
        flex-shrink: 0;
    }

    .hidden-nav .nav-content {
        flex: 1;
        text-align: left;
    }

    .hidden-nav .nav-label {
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 3px;
        color: var(--text-light);
        line-height: 1.2;
    }

    .hidden-nav .nav-description {
        font-size: 0.75rem;
        color: var(--text-muted);
        line-height: 1.3;
    }

    /* Active state improvements */
    .hidden-nav .nav-item.active {
        background: var(--accent);
        color: white;
        border-color: var(--accent);
        box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
    }

    .hidden-nav .nav-item.active:hover {
        background: var(--accent-dark);
        transform: translateX(8px);
    }

    .hidden-nav .nav-item.active .nav-icon {
        background: white;
        color: var(--accent);
    }

    .hidden-nav .nav-item.active .nav-label {
        color: white;
    }

    .hidden-nav .nav-item.active .nav-description {
        color: rgba(255, 255, 255, 0.8);
    }

    /* Scrollbar styling for the hidden nav */
    .hidden-nav::-webkit-scrollbar {
        width: 4px;
    }

    .hidden-nav::-webkit-scrollbar-track {
        background: var(--dark-bg);
    }

    .hidden-nav::-webkit-scrollbar-thumb {
        background: var(--border);
        border-radius: 2px;
    }

    .hidden-nav::-webkit-scrollbar-thumb:hover {
        background: var(--primary);
    }

    /* Logo */
    .logo-section {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-top: 20px;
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

    /* Close button */
    .nav-close-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        background: var(--card-bg-light);
        border: 1px solid var(--border);
        border-radius: 50%;
        width: 30px;
        height: 30px;
        display: none;
        align-items: center;
        justify-content: center;
        color: var(--text-muted);
        cursor: pointer;
        transition: var(--transition);
        z-index: 10000;
        font-size: 0.9rem;
    }

    .nav-close-btn:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }

/* Mobile-first responsive design */
@media (max-width: 768px) {
    .nav-hover-trigger {
        width: 15px;
    }

    .nav-hover-trigger:hover {
        width: 20px;
    }

    .nav-indicator {
        width: 14px;
        height: 28px;
        font-size: 0.65rem;
    }

    .nav-hover-trigger:hover .nav-indicator {
        width: 16px;
    }

    /* FIX: Ensure hidden nav takes full viewport width and covers entire screen */
    .hidden-nav {
        width: 100vw;
        left: -100vw;
        right: 0; /* Ensure it extends to the right edge */
    }

    /* FIX: Ensure navigation content spans full width */
    .hidden-nav .left-navigation {
        width: 100%;
    }

    .hidden-nav .nav-section {
        width: 100%;
    }

    .hidden-nav .nav-header {
        padding: 20px 20px 15px;
        width: 100%;
        box-sizing: border-box; /* Include padding in width calculation */
    }

    .hidden-nav .nav-title {
        font-size: 1.2rem;
        padding-right: 40px;
        width: 100%;
    }

    .hidden-nav .nav-subtitle {
        font-size: 0.75rem;
        padding-right: 40px;
        width: 100%;
    }

    .hidden-nav .nav-menu {
        padding: 10px 0;
        width: 100%;
    }

    /* FIX: Ensure nav items span full available width */
    .hidden-nav .nav-item {
        padding: 12px 15px;
        margin: 0 8px 5px;
        width: calc(100% - 16px);
        box-sizing: border-box;
    }

    .hidden-nav .nav-icon {
        width: 36px;
        height: 36px;
        font-size: 0.9rem;
        margin-right: 10px;
    }

    .hidden-nav .nav-label {
        font-size: 0.85rem;
    }

    .hidden-nav .nav-description {
        font-size: 0.7rem;
    }

    /* Show close button on mobile */
    .nav-close-btn {
        display: flex;
    }

    /* Improve touch targets for mobile */
    .nav-item {
        min-height: 50px;
    }
}

@media (max-width: 480px) {
    /* FIX: Double-check full viewport coverage */
    .hidden-nav {
        width: 100vw;
        left: -100vw;
    }

    .nav-hover-trigger {
        width: 12px;
    }

    .nav-hover-trigger:hover {
        width: 16px;
    }

    .nav-indicator {
        width: 12px;
        height: 26px;
        font-size: 0.6rem;
    }

    .nav-hover-trigger:hover .nav-indicator {
        width: 14px;
    }

    .hidden-nav .nav-header {
        padding: 20px 20px 15px;
    }

    .hidden-nav .nav-menu {
        padding: 8px 0;
    }

    /* FIX: Adjust nav item width for smaller margins */
    .hidden-nav .nav-item {
        padding: 14px 15px;
        margin: 0 5px 4px;
        width: calc(100% - 10px);
    }

    /* Larger touch targets for very small screens */
    .nav-item {
        min-height: 55px;
    }
}

@media (max-width: 360px) {
    .hidden-nav .nav-header {
        padding: 20px 15px 12px;
    }

    .hidden-nav .nav-title {
        font-size: 1.1rem;
    }

    /* FIX: Ensure full width coverage on very small screens */
    .hidden-nav .nav-item {
        padding: 12px 12px;
        margin: 0 5px 4px;
        width: calc(100% - 10px);
    }

    .hidden-nav .nav-icon {
        width: 32px;
        height: 32px;
        font-size: 0.85rem;
        margin-right: 8px;
    }
}

    /* Prevent body scroll when nav is open on mobile */
    body.nav-open {
        overflow: hidden;
    }

    /* Animation for the indicator */
    @keyframes pulse {
        0% { opacity: 0.5; }
        50% { opacity: 0.8; }
        100% { opacity: 0.5; }
    }

    /* Add subtle pulse animation on page load */
    .nav-indicator {
        animation: pulse 3s ease-in-out;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const hiddenNav = document.querySelector('.hidden-nav');
        const hoverTrigger = document.querySelector('.nav-hover-trigger');
        const closeBtn = document.querySelector('.nav-close-btn');
        const navIndicator = document.querySelector('.nav-indicator');
        
        // Helper to compute off-screen left value depending on viewport
        function getHiddenNavLeft() {
            return window.innerWidth <= 768 ? `-100vw` : '-320px';
        }

        // Ensure nav starts completely hidden at the correct offset
        hiddenNav.style.left = getHiddenNavLeft();
        hiddenNav.style.opacity = '0';
        
        // Add active state based on current URL
        const currentPath = window.location.pathname;
        const navItems = document.querySelectorAll('.nav-item');
        
        navItems.forEach(item => {
            if (item.href && currentPath.includes(new URL(item.href).pathname)) {
                item.classList.add('active');
            }
        });

        // Close navigation when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 768) {
                const isClickInsideNav = hiddenNav.contains(event.target);
                const isClickOnTrigger = hoverTrigger.contains(event.target);
                
                if (!isClickInsideNav && !isClickOnTrigger && isNavOpen()) {
                    hideNavigation();
                }
            }
        });

        // Close navigation with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && isNavOpen()) {
                hideNavigation();
            }
        });

        // Check if navigation is open
        function isNavOpen() {
            // account for values like '0' or '0px'
            return hiddenNav.style.left === '0' || hiddenNav.style.left === '0px' || hiddenNav.getBoundingClientRect().left === 0;
        }

        // Function to hide navigation
        window.hideNavigation = function() {
            hiddenNav.style.left = getHiddenNavLeft();
            hiddenNav.style.opacity = '0';
            document.body.classList.remove('nav-open');
        }

        // Function to show navigation
        function showNavigation() {
            hiddenNav.style.left = '0';
            hiddenNav.style.opacity = '1';
            if (window.innerWidth <= 768) {
                document.body.classList.add('nav-open');
            }
        }

        // Handle hover trigger (desktop only)
        hoverTrigger.addEventListener('mouseenter', function() {
            if (window.innerWidth > 768) {
                showNavigation();
            }
        });
        
        // Handle click trigger (mobile)
        hoverTrigger.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                showNavigation();
            }
        });

        // Keep navigation open when hovering over it (desktop)
        hiddenNav.addEventListener('mouseenter', function() {
            if (window.innerWidth > 768) {
                showNavigation();
            }
        });

        // Hide navigation when mouse leaves both trigger and nav (desktop)
        hoverTrigger.addEventListener('mouseleave', function(event) {
            if (window.innerWidth > 768) {
                const relatedTarget = event.relatedTarget;
                if (!hiddenNav.contains(relatedTarget) && relatedTarget !== hiddenNav) {
                    setTimeout(() => {
                        if (!hiddenNav.matches(':hover')) {
                            hideNavigation();
                        }
                    }, 100);
                }
            }
        });

        hiddenNav.addEventListener('mouseleave', function(event) {
            if (window.innerWidth > 768) {
                const relatedTarget = event.relatedTarget;
                if (!hoverTrigger.contains(relatedTarget) && relatedTarget !== hoverTrigger) {
                    setTimeout(() => {
                        if (!hoverTrigger.matches(':hover')) {
                            hideNavigation();
                        }
                    }, 100);
                }
            }
        });

        // Add hover effects to nav items (desktop only)
        if (window.innerWidth > 768) {
            document.querySelectorAll('.nav-item').forEach(item => {
                item.addEventListener('mouseenter', function() {
                    if (!this.classList.contains('active')) {
                        this.style.transform = 'translateX(8px)';
                    }
                });
                
                item.addEventListener('mouseleave', function() {
                    if (!this.classList.contains('active')) {
                        this.style.transform = 'translateX(0)';
                    }
                });
            });
        }

        // Touch support for mobile
        let touchStartX = 0;
        let touchEndX = 0;

        document.addEventListener('touchstart', function(event) {
            touchStartX = event.changedTouches[0].screenX;
        });

        document.addEventListener('touchend', function(event) {
            touchEndX = event.changedTouches[0].screenX;
            handleSwipe();
        });

        function handleSwipe() {
            const swipeThreshold = 50;
            const swipeDistance = touchEndX - touchStartX;

            // Swipe right from left edge to open
            if (touchStartX <= 50 && swipeDistance > swipeThreshold) {
                showNavigation();
            }
            
            // Swipe left to close
            if (isNavOpen() && swipeDistance < -swipeThreshold) {
                hideNavigation();
            }
        }

        // Handle list item click for Steam connection
        window.handleListItemClick = function() {
            @if(auth()->user()->steam_id)
                window.location.href = '{{ url('/steam/inventory') }}';
            @else
                const proceed = confirm('You need to connect your Steam account to list items. Would you like to connect now?');
                if (proceed) {
                    window.location.href = '{{ route('steam.login') }}';
                }
            @endif
        };

        // Handle window resize: update hidden offset when resizing and hide on larger screens
        window.addEventListener('resize', function() {
            // If nav is not open, keep it hidden at the updated offset
            if (!isNavOpen()) {
                hiddenNav.style.left = getHiddenNavLeft();
            }

            if (window.innerWidth > 768 && isNavOpen()) {
                hideNavigation();
            }
        });

        // Add indicator animation on first visit
        let hasSeenIndicator = sessionStorage.getItem('navIndicatorSeen');
        if (!hasSeenIndicator) {
            // Add more prominent animation for first-time users
            navIndicator.style.animation = 'pulse 2s ease-in-out 3';
            sessionStorage.setItem('navIndicatorSeen', 'true');
        }
    });
</script>