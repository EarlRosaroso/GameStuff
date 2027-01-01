<script src="{{ asset('js/escape-html.js') }}"></script>
<script>
    // Notification functions
    function formatTimeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);

        let interval = Math.floor(seconds / 31536000);
        if (interval >= 1) return interval + " year" + (interval > 1 ? "s" : "") + " ago";

        interval = Math.floor(seconds / 2592000);
        if (interval >= 1) return interval + " month" + (interval > 1 ? "s" : "") + " ago";

        interval = Math.floor(seconds / 86400);
        if (interval >= 1) return interval + " day" + (interval > 1 ? "s" : "") + " ago";

        interval = Math.floor(seconds / 3600);
        if (interval >= 1) return interval + " hour" + (interval > 1 ? "s" : "") + " ago";

        interval = Math.floor(seconds / 60);
        if (interval >= 1) return interval + " minute" + (interval > 1 ? "s" : "") + " ago";

        return "just now";
    }

    // Load notifications function
    async function loadNotifications() {
        const listEl = document.querySelector('#notif-list .notification-list');
        const countEl = document.getElementById('notif-count');
        const markAllReadBtn = document.getElementById('markAllRead');

        if (!listEl || !countEl || !markAllReadBtn) return;

        try {
            console.log('🔔 Loading notifications from API...');
            
            // Show loading state
            listEl.innerHTML = '<div class="text-center no-notifications">Loading notifications...</div>';
            markAllReadBtn.disabled = true;
            
            // Use API route
            const res = await fetch('/api/notifications');
            console.log('🔔 Response status:', res.status, res.statusText);
            
            if (!res.ok) {
                throw new Error(`HTTP error! status: ${res.status}`);
            }
            
            const data = await res.json();
            console.log('🔔 Successfully loaded notifications:', data.length);
            
            if (!Array.isArray(data)) {
                throw new Error('Invalid response format');
            }
            
            // Process notifications
            listEl.innerHTML = '';

            // All notifications from API are unread (since we only fetch unread ones)
            const unreadNotifications = data;
            const totalNotifications = data.length;
            
            // Update badge with unread count
            countEl.textContent = unreadNotifications.length;
            countEl.classList.toggle('hidden', unreadNotifications.length === 0);

            // Enable/disable mark all as read button
            markAllReadBtn.disabled = unreadNotifications.length === 0;

            if (totalNotifications === 0) {
                listEl.innerHTML = '<div class="no-notifications">No notifications</div>';
                return;
            }

            // Show all notifications in dropdown (all are unread)
            const notificationsToShow = data.slice(0, 20); // Show first 20 notifications

            for (const n of notificationsToShow) {
                const notificationItem = document.createElement('div');
                notificationItem.className = 'notification-item unread';
                let content = '';

                // Values come from users: these two return them ready for HTML and for URLs
                const getValue = (key, fallback = 'Unknown') => escapeHtml(n[key] ?? fallback);
                const getId = (key) => n[key] == null ? '#' : encodeURIComponent(n[key]);

                if (n.type === 'message') {
                    const username = getValue('from_username');
                    const message = getValue('message');
                    const link = `/user/${getId('from_user_id')}/message`;

                    content = `
                        <a href="${link}" class="notif-link" data-user="${getId('from_user_id')}" data-type="message">
                            <div class="notification-type message">Message • New</div>
                            <div class="notification-content">
                                ${username}: "${message}"
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'purchase') {
                    const itemName = getValue('item_name');
                    const buyerUsername = getValue('buyer_username');
                    const price = getValue('price', 0);
                    const message = n.message == null ? `Your item "${itemName}" has been purchased by ${buyerUsername} for ${price} GSCoins.` : getValue('message');

                    content = `
                        <a href="/market/history" class="notif-link" data-type="purchase">
                            <div class="notification-type purchase">Purchase • New</div>
                            <div class="notification-content">
                                ${message}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_bid') {
                    const bidder = getValue('bidder', 'Someone');
                    const amount = getValue('amount', 0);
                    const item = getValue('item', 'an item');
                    const appid = getId('appid');
                    const classid = getId('classid');
                    const instanceid = getId('instanceid');
                    const assetid = getId('steam_asset_id');

                    content = `
                        <a href="/auction-item/${appid}/${classid}/${instanceid}/${assetid}" class="notif-link" data-type="auction_bid">
                            <div class="notification-type auction_bid">Auction bid • New</div>
                            <div class="notification-content">
                                ${bidder} placed a bid of ${amount} GSCoins on "${item}".
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_outbid') {
                    const item = getValue('item', 'an item');
                    const newBidder = getValue('new_bidder', 'Someone');
                    const newAmount = getValue('new_amount', 0);
                    const prevAmount = getValue('prev_amount', 0);
                    const appid = getId('appid');
                    const classid = getId('classid');
                    const instanceid = getId('instanceid');
                    const assetid = getId('steam_asset_id');

                    content = `
                        <a href="/auction-item/${appid}/${classid}/${instanceid}/${assetid}" class="notif-link" data-type="auction_outbid">
                            <div class="notification-type auction_outbid">Outbid • New</div>
                            <div class="notification-content">
                                You were outbid on "${item}". Previous bid: ${prevAmount} GSCoins. New bid: ${newBidder} with ${newAmount} GSCoins.
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_closed') {
                    const winner = getValue('winner', 'someone');
                    const amount = getValue('amount', 0);
                    const item = getValue('item', 'an item');
                    const itemId = getId('item_id');

                    content = `
                        <a href="/auction/${itemId}" class="notif-link" data-type="auction_closed">
                            <div class="notification-type auction_closed">Auction closed • New</div>
                            <div class="notification-content">
                                Your auction "${item}" was won by ${winner} for ${amount} GSCoins.
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_won') {
                    const seller = getValue('seller', 'someone');
                    const amount = getValue('amount', 0);
                    const item = getValue('item', 'an item');
                    const itemId = getId('item_id');

                    content = `
                        <a href="/auction/${itemId}/receive" class="notif-link" data-type="auction_won">
                            <div class="notification-type auction_won">Auction won • New</div>
                            <div class="notification-content">
                                You won the auction "${item}" from ${seller} for ${amount} GSCoins.
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_lost') {
                    const winner = getValue('winner', 'someone');
                    const amount = getValue('amount', 0);
                    const item = getValue('item', 'an item');
                    const itemId = getId('item_id');

                    content = `
                        <a href="/auction/${itemId}" class="notif-link" data-type="auction_lost">
                            <div class="notification-type auction_lost">Auction lost • New</div>
                            <div class="notification-content">
                                You lost the auction "${item}". Final winning bid: ${amount} GSCoins by ${winner}.
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_end') {
                    const winner = getValue('winner', 'someone');
                    const amount = getValue('amount', 0);
                    const item = getValue('item', 'an item');
                    const itemId = getId('item_id');

                    content = `
                        <a href="/auction/${itemId}" class="notif-link" data-type="auction_end">
                            <div class="notification-type auction_end">Auction ended • New</div>
                            <div class="notification-content">
                                Auction for "${item}" has ended. Winner: ${winner} (${amount} GSCoins).
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_end_seller') {
                    const winner = getValue('winner', 'someone');
                    const amount = getValue('amount', 0);
                    const item = getValue('item', 'an item');
                    const itemId = getId('item_id');

                    content = `
                        <a href="/auction/${itemId}" class="notif-link" data-type="auction_end_seller">
                            <div class="notification-type auction_end_seller">Auction ended • New</div>
                            <div class="notification-content">
                                Auction for "${item}" has ended. Winner: ${winner} (${amount} GSCoins).
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_purchase') {
                    const buyer = getValue('winner', 'someone');
                    const amount = getValue('amount', 0);
                    const item = getValue('item', 'an item');
                    const message = n.message == null ? `Your auction item "${item}" was purchased by ${buyer} for ${amount} GSCoins.` : getValue('message');

                    content = `
                        <a href="/auction/${getId('item_id')}" class="notif-link" data-type="auction_purchase">
                            <div class="notification-type auction_purchase">Auction purchased • New</div>
                            <div class="notification-content">
                                ${message}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_cancelled') {
                    content = `
                        <a href="/auction/${getId('item_id')}" class="notif-link" data-type="auction_cancelled">
                            <div class="notification-type auction_cancelled">Auction taken down • New</div>
                            <div class="notification-content">
                                ${getValue('message')}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'auction_ending') {
                    content = `
                        <a href="/auction/${getId('item_id')}" class="notif-link" data-type="auction_ending">
                            <div class="notification-type auction_ending">Auction ending soon • New</div>
                            <div class="notification-content">
                                ${getValue('message')}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'listing_taken_down') {
                    content = `
                        <a href="${n.listing === 'auction' ? '/user/auction-listings' : '/market-listings'}" class="notif-link" data-type="listing_taken_down">
                            <div class="notification-type listing_taken_down">Listing taken down • New</div>
                            <div class="notification-content">
                                ${getValue('message')}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'user_report') {
                    content = `
                        <a href="/admin/reports" class="notif-link" data-type="user_report">
                            <div class="notification-type user_report">User report • New</div>
                            <div class="notification-content">
                                <strong>Report #${getValue('report_id')}</strong><br>
                                ${getValue('reporter_name')} (UID ${getValue('reporter_id')}) - ${getValue('report_type')}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'report_closed') {
                    content = `
                        <a href="/reports" class="notif-link" data-type="report_closed">
                            <div class="notification-type report_closed">Report closed • New</div>
                            <div class="notification-content">
                                ${getValue('message')}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'cashout') {
                    content = `
                        <a href="/cashout/history" class="notif-link" data-type="cashout">
                            <div class="notification-type cashout">Cash-out • New</div>
                            <div class="notification-content">
                                ${getValue('message')}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'cashout_request') {
                    content = `
                        <a href="/admin/cashouts" class="notif-link" data-type="cashout_request">
                            <div class="notification-type cashout_request">Cash-out request • New</div>
                            <div class="notification-content">
                                ${getValue('message')}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else if (n.type === 'system') {
                    const message = getValue('message', 'System announcement.');

                    content = `
                        <a href="#" class="notif-link" data-type="system">
                            <div class="notification-type system">System • Announcement</div>
                            <div class="notification-content">
                                ${message}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </a>
                    `;
                } else {
                    const message = getValue('message', 'Notification');
                    content = `
                        <div>
                            <div class="notification-type">Notification • New</div>
                            <div class="notification-content">
                                ${message}
                            </div>
                            <div class="notification-time">${formatTimeAgo(n.created_at)}</div>
                        </div>
                    `;
                }

                notificationItem.innerHTML = content;
                listEl.appendChild(notificationItem);
            }

        } catch (error) {
            console.error('❌ Error loading notifications:', error);
            
            // Show user-friendly error message
            listEl.innerHTML = `
                <div class="no-notifications error-state">
                    <div>Failed to load notifications</div>
                    <small>Please try again later</small>
                </div>
            `;
            
            // Reset badge count on error
            countEl.textContent = '0';
            countEl.classList.add('hidden');
            markAllReadBtn.disabled = true;
        }
    }

    // Enhanced Mark All as Read with error handling and visual feedback
    async function markAllNotificationsAsRead() {
        const markAllReadBtn = document.getElementById('markAllRead');
        const countEl = document.getElementById('notif-count');
        
        if (!markAllReadBtn || markAllReadBtn.disabled) return;

        try {
            console.log('📝 Marking all notifications as read...');
            
            // Show loading state
            const originalText = markAllReadBtn.innerHTML;
            markAllReadBtn.innerHTML = 'Marking...';
            markAllReadBtn.disabled = true;
            
            // Use API route
            const res = await fetch('/api/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json'
                }
            });
            
            if (!res.ok) {
                throw new Error(`HTTP error! status: ${res.status}`);
            }
            
            const result = await res.json();
            console.log('✅ Mark all read result:', result);
            
            // Show success feedback
            markAllReadBtn.innerHTML = 'All marked read!';
            markAllReadBtn.style.background = 'var(--primary)';
            
            // Update badge count
            countEl.textContent = '0';
            countEl.classList.add('hidden');
            
            // Clear notification list
            const listEl = document.querySelector('#notif-list .notification-list');
            if (listEl) {
                listEl.innerHTML = '<div class="no-notifications">All notifications marked as read</div>';
            }
            
            // Reset button after delay
            setTimeout(() => {
                markAllReadBtn.innerHTML = originalText;
                markAllReadBtn.style.background = '';
                markAllReadBtn.disabled = true;
            }, 2000);
            
        } catch (error) {
            console.error('❌ Error marking notifications as read:', error);
            
            // Show error feedback
            markAllReadBtn.innerHTML = 'Failed!';
            markAllReadBtn.style.background = 'var(--danger)';
            
            // Reset button after delay
            setTimeout(() => {
                markAllReadBtn.innerHTML = 'Mark all as read';
                markAllReadBtn.style.background = '';
                markAllReadBtn.disabled = false;
            }, 2000);
        }
    }

    // Load notifications with retry mechanism
    function loadNotificationsWithRetry() {
        let retryCount = 0;
        const maxRetries = 3;
        
        function attemptLoad() {
            loadNotifications().catch(error => {
                retryCount++;
                if (retryCount < maxRetries) {
                    console.log(`🔄 Retrying notifications load (${retryCount}/${maxRetries})...`);
                    setTimeout(attemptLoad, 2000 * retryCount); // Exponential backoff
                }
            });
        }
        
        attemptLoad();
    }

    // Logout modal functions
    function showLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function confirmLogout() {
        const logoutForm = document.getElementById('logout-form');
        if (logoutForm) {
            logoutForm.submit();
        }
    }

    // Close modal when clicking outside
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('logoutModal');
        if (event.target === modal) {
            closeLogoutModal();
        }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeLogoutModal();
        }
    });

    // Phone menu
    const menuBtn = document.getElementById('menuBtn');

    if (menuBtn) {
        const menuNav = menuBtn.closest('nav');
        const setMenu = (open) => {
            // Closing hides the focused link, so the button takes over its focus
            if (!open && document.activeElement.closest('#sideMenu') && menuOpen()) menuBtn.focus({ preventScroll: true });
            menuBtn.setAttribute('aria-expanded', open);
        };
        const menuOpen = () => menuBtn.getAttribute('aria-expanded') === 'true';

        menuBtn.addEventListener('click', () => setMenu(!menuOpen()));

        // Capture: the dropdown buttons stop their clicks from bubbling
        document.addEventListener('click', (e) => {
            if (!menuNav.contains(e.target) || e.target.closest('a')) setMenu(false);
        }, true);

        // Tab past the last entry: the rest of the page lies under the menu
        menuNav.addEventListener('focusout', (e) => {
            if (e.relatedTarget && !menuNav.contains(e.relatedTarget)) setMenu(false);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && menuOpen()) {
                setMenu(false);
                menuBtn.focus();
            }
        });
    }

    // Profile dropdown functionality
    const profileDropdownBtn = document.getElementById('profileDropdownBtn');
    const profileDropdown = document.getElementById('profileDropdown');
    const profileLogoutBtn = document.getElementById('profileLogoutBtn');

    if (profileDropdownBtn && profileDropdown) {
        profileDropdownBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.classList.toggle('show');
            
            // Close other dropdowns
            notificationDropdown.classList.remove('show');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!profileDropdown.contains(e.target) && !profileDropdownBtn.contains(e.target)) {
                profileDropdown.classList.remove('show');
            }
        });
    }

    // Logout functionality from profile dropdown
    if (profileLogoutBtn) {
        profileLogoutBtn.addEventListener('click', () => {
            showLogoutModal();
        });
    }

    // Enhanced notification dropdown functionality
    const notificationBtn = document.getElementById('messagesDropdownBtn');
    const notificationDropdown = document.getElementById('notif-list');
    const markAllReadBtn = document.getElementById('markAllRead');

    if (notificationBtn && notificationDropdown) {
        notificationBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            
            // Close profile dropdown if open
            if (profileDropdown) profileDropdown.classList.remove('show');
            
            // Toggle notification dropdown
            notificationDropdown.classList.toggle('show');
            
            // Load notifications when dropdown is opened
            if (notificationDropdown.classList.contains('show')) {
                loadNotificationsWithRetry();
            }
        });

        // Enhanced click outside handler for mobile
        document.addEventListener('click', (e) => {
            const isNotificationBtn = notificationBtn.contains(e.target);
            const isInNotificationDropdown = notificationDropdown.contains(e.target);
            const isProfileBtn = profileDropdownBtn?.contains(e.target);
            const isInProfileDropdown = profileDropdown?.contains(e.target);
            
            if (!isNotificationBtn && !isInNotificationDropdown) {
                notificationDropdown.classList.remove('show');
            }
            if (!isProfileBtn && !isInProfileDropdown && profileDropdown) {
                profileDropdown.classList.remove('show');
            }
        });
    }

    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            await markAllNotificationsAsRead();
        });
    }

    // Add touch event support for mobile
    document.addEventListener('touchstart', function(e) {
        // Close dropdowns when tapping outside on mobile
        if (window.innerWidth <= 768) {
            const isNotificationBtn = notificationBtn.contains(e.target);
            const isInNotificationDropdown = notificationDropdown.contains(e.target);
            const isProfileBtn = profileDropdownBtn?.contains(e.target);
            const isInProfileDropdown = profileDropdown?.contains(e.target);
            
            if (!isNotificationBtn && !isInNotificationDropdown) {
                notificationDropdown.classList.remove('show');
            }
            
            if (!isProfileBtn && !isInProfileDropdown && profileDropdown) {
                profileDropdown.classList.remove('show');
            }
        }
    });

    // Handle window resize and close dropdowns on mobile
    function handleMobileResponsive() {
        // Close dropdowns when window is resized to mobile
        if (window.innerWidth <= 768) {
            const dropdowns = document.querySelectorAll('.notification-dropdown.show, .profile-dropdown.show');
            dropdowns.forEach(dropdown => {
                dropdown.classList.remove('show');
            });
        }
    }

    // Add resize event listener
    window.addEventListener('resize', handleMobileResponsive);

    // Initialize notifications on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadNotificationsWithRetry();
    });
</script>