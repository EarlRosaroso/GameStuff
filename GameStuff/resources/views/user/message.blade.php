@php
    $me = auth()->user();
    $closed = $senderIsMuted || $blockedByMe || $blockedMe;
@endphp

<x-layout title="Message - GameStuff">
    <x-slot:head>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script src="https://cdn.socket.io/4.7.2/socket.io.min.js"></script>
        <x-chat-socket />
    </x-slot:head>

    <div class="chat">
        <header class="balance calm">
            <svg class="icon pile" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4V5Z"/></svg>
            <a class="seller" href="{{ route('profile.public', $chatUser->username) }}">
                <x-avatar :user="$chatUser" class="icon-btn" />
                <h1>Chat with {{ $chatUser->username }}</h1>
            </a>
            <form id="blockForm" class="button-row" method="POST" action="{{ route('block.user') }}">
                @csrf
                <input type="hidden" name="blocked_id" value="{{ $chatUser->id }}">
                <button type="submit" @class(['btn', 'risky' => !$blockedByMe]) id="blockBtn" autocomplete="off" @disabled($senderIsMuted)>
                    {{ $blockedByMe ? 'Unblock user' : 'Block user' }}
                </button>
            </form>
        </header>

        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="notice error" role="alert">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif

        <div class="panel">
            <div id="messages" role="log" aria-label="Messages" tabindex="0">
                @if ($more)
                    <button type="button" class="btn" id="olderBtn">Show older messages</button>
                @endif
                @forelse ($messages as $msg)
                    <x-chat-message :id="$msg['id']" :user="$msg['mine'] ? $me : $chatUser" :mine="$msg['mine']"
                        :text="$msg['text']" :time="$msg['time']" :seen="$msg['seen']" />
                @empty
                    <div class="empty-state">
                        <h2>No messages yet</h2>
                        <p>Start a conversation with {{ $chatUser->username }}</p>
                    </div>
                @endforelse
            </div>

            <p id="typingIndicator" class="muted" hidden>{{ Str::limit($chatUser->username, 20) }} is typing...</p>

            @if ($closed)
                <p class="notice" id="blockNotice" role="status">
                    @if ($senderIsMuted)
                        You have been muted by an admin. Check your email for the reason, or write to {{ config('app.contact_email') }}.
                    @elseif ($blockedMe)
                        You are blocked by this user.
                    @else
                        You blocked this user.
                    @endif
                </p>
            @endif
            <p class="form-errors" id="sendError" role="alert"></p>
            <div class="chat-input">
                <label class="visually-hidden" for="messageInput">Your message</label>
                <textarea class="filter-input" id="messageInput" rows="1" placeholder="Type your message..." autocomplete="off" @disabled($closed)></textarea>
                <button type="button" class="btn primary" id="sendBtn" autocomplete="off" @disabled($closed)>Send</button>
            </div>
        </div>
    </div>

    <template id="sentTemplate"><x-chat-message :user="$me" :mine="true" /></template>
    <template id="receivedTemplate"><x-chat-message :user="$chatUser" :mine="false" /></template>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const user = @js($me->only('id', 'username'));
            const recipientId = @js($chatUser->id);

            const socket = connectChat();
            const msgBox = document.getElementById('messageInput');
            const sendBtn = document.getElementById('sendBtn');
            const messageArea = document.getElementById('messages');
            const typingIndicator = document.getElementById('typingIndicator');
            const sendError = document.getElementById('sendError');

            const post = (url, data) => fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const clock = date => date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });

            const resize = () => {
                msgBox.style.height = 'auto';
                msgBox.style.height = `${msgBox.scrollHeight + 2}px`; // and its border
            };

            const scrollToBottom = () => { messageArea.scrollTop = messageArea.scrollHeight; };

            const build = ({ id, mine, text, time, seen = '' }) => {
                const bubble = document.getElementById(mine ? 'sentTemplate' : 'receivedTemplate').content.firstElementChild.cloneNode(true);
                if (id) bubble.dataset.id = id;
                bubble.querySelector('.bubble-text').textContent = text;
                bubble.querySelector('.timestamp').textContent = time;
                bubble.querySelector('.seen-indicator').textContent = seen;
                return bubble;
            };

            const addMessage = text => {
                messageArea.querySelector('.empty-state')?.remove();
                const bubble = messageArea.appendChild(build({ mine: true, text, time: `Today ${clock(new Date())}` }));
                scrollToBottom();
                return bubble;
            };

            // A second click would undo the block
            document.getElementById('blockForm').addEventListener('submit', () => {
                document.getElementById('blockBtn').disabled = msgBox.disabled = sendBtn.disabled = true;
            });

            let typingTimer;
            msgBox.addEventListener('input', () => {
                resize();
                socket.emit('chat:typing');
                clearTimeout(typingTimer);
                typingTimer = setTimeout(() => socket.emit('chat:stop_typing'), 1000);
            });

            socket.on('chat:typing', ({ username }) => {
                if (username !== user.username) typingIndicator.hidden = false;
            });
            socket.on('chat:stop_typing', () => { typingIndicator.hidden = true; });

            let lastSeen, arrived;
            const markSeen = () => {
                // A missed message can sit above one sent from here
                const last = arrived ?? messageArea.lastElementChild;
                if (!last?.classList.contains('received') || last === lastSeen) return;
                lastSeen = last;
                post('/messages/mark-seen', { otherUserId: recipientId })
                    .catch(err => console.error('Failed to save the seen time:', err));
            };
            msgBox.addEventListener('focus', markSeen);

            const history = async query => {
                const res = await fetch(`/user/${recipientId}/messages?${query}`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw Object.assign(new Error(`HTTP ${res.status}`), { status: res.status });
                return res.json();
            };

            // The highest id a sync has returned: one sent from here could be above a missed one
            let lastId = @js($messages->last()['id'] ?? 0);
            let retryTimer;
            const sync = async () => {
                let data;
                try {
                    data = await history(`after=${lastId}`);
                } catch (err) {
                    console.error('Failed to load new messages:', err);
                    // Signed out or an unreadable answer: trying again would not help
                    if (err.status < 500 || err.name === 'SyntaxError') return;
                    clearTimeout(retryTimer);
                    retryTimer = setTimeout(sync, 5000);
                    return;
                }

                let added;
                for (const row of data.messages) {
                    lastId = Math.max(lastId, row.id);
                    const shown = [...messageArea.children];
                    if (row.mine || shown.some(bubble => Number(bubble.dataset.id) === row.id)) continue;
                    messageArea.querySelector('.empty-state')?.remove();
                    added = messageArea.insertBefore(build(row), shown.find(bubble => Number(bubble.dataset.id) > row.id) ?? null);
                }
                if (added) {
                    arrived = added;
                    scrollToBottom();
                    if (document.activeElement === msgBox) markSeen();
                }
                if (data.more) await sync();
            };

            const olderBtn = document.getElementById('olderBtn');
            olderBtn?.addEventListener('click', async () => {
                const focused = document.activeElement === olderBtn;
                olderBtn.disabled = true;
                sendError.textContent = '';
                try {
                    const { messages, more } = await history(`before=${olderBtn.nextElementSibling.dataset.id}`);
                    const height = messageArea.scrollHeight;
                    messageArea.setAttribute('aria-live', 'off'); // old messages are not read out as new
                    setTimeout(() => messageArea.removeAttribute('aria-live'), 500);
                    olderBtn.after(...messages.map(build));
                    if (!more) olderBtn.remove();
                    messageArea.scrollTop += messageArea.scrollHeight - height; // the reader stays in place
                } catch (err) {
                    console.error('Failed to load older messages:', err);
                    sendError.textContent = 'Older messages could not be loaded. Please try again.';
                }
                olderBtn.disabled = false;
                // Disabling or removing the button loses the focus
                if (focused && document.activeElement !== msgBox) (olderBtn.isConnected ? olderBtn : messageArea).focus({ preventScroll: true });
            });

            socket.on('connect', () => {
                socket.emit('chat:join', { otherUserId: recipientId });
                sync();
            });
            socket.on('connect_error', err => console.error('Chat connection error:', err));

            // Returns what went wrong, or nothing when the message is saved
            const send = async (message, bubble) => {
                try {
                    const res = await post('/messages/store', { receiver_id: recipientId, message });
                    if (res.status === 419) return 'Your session has expired. Reload the page and try again.';
                    const data = await res.json().catch(() => null);
                    if (data?.success) {
                        bubble.dataset.id = data.message_id;
                        return;
                    }
                    return data?.error || data?.errors?.message?.[0] || 'Please try again.';
                } catch (err) {
                    console.error('Message request error:', err);
                    return 'Network error. Please try again.';
                }
            };

            sendBtn.addEventListener('click', async () => {
                const original = msgBox.value;
                if (!original.trim()) return;

                const bubble = addMessage(original.trim());
                msgBox.value = '';
                sendError.textContent = '';
                resize();
                clearTimeout(typingTimer);
                socket.emit('chat:stop_typing');

                const problem = await send(original, bubble);
                if (!problem) return;
                sendError.textContent = `Your message was not sent. ${problem}`;
                if (msgBox.value) { // something new was typed, so the unsent text stays in the list
                    bubble.querySelector('.seen-indicator').textContent = '· Not sent';
                } else {
                    bubble.remove();
                    msgBox.value = original;
                    resize();
                }
            });

            msgBox.addEventListener('keydown', e => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendBtn.click();
                }
            });

            // Loaded like a missed message, so both look the same
            socket.on('chat:receive', ({ senderId }) => {
                if (senderId === user.id) return; // already in the list
                typingIndicator.hidden = true;
                sync();
            });

            socket.on('chat:seen', ({ seenBy, seenAt }) => {
                const last = messageArea.lastElementChild;
                if (seenBy === user.id || !last?.classList.contains('sent')) return;
                const indicator = last.querySelector('.seen-indicator');
                if (indicator.textContent.trim()) return;

                const seen = new Date(seenAt);
                const day = seen.toDateString() === new Date().toDateString() ? 'Today' : seen.toLocaleDateString();
                indicator.textContent = `· Seen at ${day} ${clock(seen)}`;
            });

            scrollToBottom();
            msgBox.focus();
        });
    </script>
</x-layout>
