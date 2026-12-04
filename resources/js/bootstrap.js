import 'bootstrap';

import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

if (import.meta.env.VITE_REVERB_APP_KEY) {
    const reverbPort = Number(import.meta.env.VITE_REVERB_PORT);
    const configuredReverbPort = Number.isInteger(reverbPort) && reverbPort > 0;
    const reverbScheme = import.meta.env.VITE_REVERB_SCHEME || window.location.protocol.slice(0, -1);

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
        ...(configuredReverbPort ? { wsPort: reverbPort, wssPort: reverbPort } : {}),
        forceTLS: reverbScheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}