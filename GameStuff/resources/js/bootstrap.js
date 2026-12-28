/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allows your team to easily build robust real-time web applications.
 */

import Echo from 'laravel-echo';

window.Pusher = require('pusher-js');

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    wsHost: import.meta.env.VITE_PUSHER_HOST,
    wsPort: import.meta.env.VITE_PUSHER_PORT,
    forceTLS: false,
    disableStats: true,
    enabledTransports: ['ws'],
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1',
});

// Chat channel
window.Echo.private('chat')
    .listen('.message.sent', (e) => {
        console.log('Received message:', e);
    });

// Item view channel for trade notifications
window.Echo.channel('item-view.{itemId}')
    .listen('.SomeoneTradingItem', (e) => {
        console.log('Someone is trading this item:', e);
        // This will be handled in your view-item.blade.php
    })
    .listen('.ItemViewUpdated', (e) => {
        console.log('Viewer count updated:', e);
        // This will be handled in your view-item.blade.php
    });