import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import axios from './axios'

let echo = null

// Initialize Echo only on client side
if (typeof window !== 'undefined') {
    // Make Pusher available globally for Laravel Echo
    window.Pusher = Pusher

    echo = new Echo({
        broadcaster: 'reverb',
        key: process.env.NEXT_PUBLIC_REVERB_APP_KEY,
        wsHost: process.env.NEXT_PUBLIC_REVERB_HOST || 'localhost',
        wsPort: process.env.NEXT_PUBLIC_REVERB_PORT || 8080,
        wssPort: process.env.NEXT_PUBLIC_REVERB_PORT || 8080,
        forceTLS: (process.env.NEXT_PUBLIC_REVERB_SCHEME || 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
        // Auth endpoint for private channels
        authEndpoint: `${process.env.NEXT_PUBLIC_BACKEND_URL || 'http://localhost:8000'}/broadcasting/auth`,
        auth: {
            headers: {
                Accept: 'application/json',
            },
        },
        // Use our configured axios instance for authentication
        authorizer: (channel, options) => {
            return {
                authorize: (socketId, callback) => {
                    axios.post('/broadcasting/auth', {
                        socket_id: socketId,
                        channel_name: channel.name
                    })
                    .then(response => {
                        callback(null, response.data)
                    })
                    .catch(error => {
                        callback(error)
                    })
                }
            }
        },
    })
}

export default echo
