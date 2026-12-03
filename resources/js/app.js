import './bootstrap';

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const pusherKey = import.meta.env.VITE_PUSHER_APP_KEY;

if (pusherKey) {
    const pusherHost = import.meta.env.VITE_PUSHER_HOST;
    const pusherPort = Number(import.meta.env.VITE_PUSHER_PORT || 443);
    const useTLS = (import.meta.env.VITE_PUSHER_SCHEME || 'https') === 'https';

    window.Echo = new Echo({
        broadcaster: 'pusher',
        key: pusherKey,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1',
        forceTLS: useTLS,
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
        ...(pusherHost
            ? {
                wsHost: pusherHost,
                wsPort: pusherPort,
                wssPort: pusherPort,
                enabledTransports: ['ws', 'wss'],
            }
            : {}),
    });

    window.dispatchEvent(new CustomEvent('echo:ready'));
}