<?php

// The admin menu: label, route, icon, hash (as in the menu of the users) and, for the cards on the dashboard, what the page is for
return [
    'Overview' => [
        ['Dashboard', 'admin.dashboard', 'M4 11 12 4l8 7v9h-5v-6H9v6H4v-9Z'],
        ['Notifications', 'user.notifications', 'M6 17V11a6 6 0 0 1 12 0v6l1.5 1h-15L6 17Zm4 4h4'],
    ],
    'Users' => [
        ['Accounts', 'admin.accounts.index', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9c0-4 3-6 7-6s7 2 7 6', '', 'Find, ban and unban user accounts'],
        ['Reports', 'admin.reports', 'M6 21V4h12l-3 4 3 4H6', '', 'Review, answer and close user reports'],
    ],
    'Money' => [
        ['Transactions', 'admin.user-transactions.index', 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6', '', 'View all user transactions'],
        ['Top-ups', 'admin.view.topup.reports', 'M12 4v11m-4-4 4 4 4-4M4 20h16', '', 'Review the top-ups of all users'],
        ['Top-up statistics', 'admin.view.topup.stats', 'M5 20V11M12 20V4M19 20v-6', '', 'View top-up numbers and trends'],
        ['Cash-outs', 'admin.cashouts', 'M12 15V4m-4 4 4-4 4 4M4 20h16', '', 'Manage cash-out requests'],
    ],
    'Items' => [
        ['Bot inventory', 'admin.bot.inventory', 'M4 8l8-4 8 4v8l-8 4-8-4V8Zm0 0 8 4 8-4M12 12v8', '', 'Manage the items that the bots hold'],
        ['User listings', 'admin.gamestuff.inventory', 'M4 4h8l8 8-8 8-8-8V4Zm4 4h.01', '', 'Check what users have listed'],
        ['Market', 'user.dashboard', 'M4 9h16l-1 11H5L4 9Zm4 0V7a4 4 0 0 1 8 0v2'],
    ],
    'System' => [
        ['Announcements', 'admin.system-announcements', 'M4 10v4h4l8 5V5l-8 5H4Zm15-1v6', '', 'Create and manage announcements'],
    ],
];
