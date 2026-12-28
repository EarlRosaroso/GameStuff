{{-- Load after socket.io: connects as the logged-in user, or as a guest who can only watch auctions --}}
<script>
    function connectChat() {
        const socket = io(@json(config('services.chat.url')), {
            // Runs on every (re)connect, so an expired token never strands an open page
            auth: (cb) => fetch('{{ route('chat.token', [], false) }}', { headers: { Accept: 'application/json' } })
                .then(res => res.ok ? res.json() : (res.status === 401 ? {} : Promise.reject(res.status)))
                .then(cb)
                .catch(() => {
                    socket.disconnect();
                    setTimeout(() => socket.connect(), 3000);
                })
        });

        return socket;
    }
</script>
