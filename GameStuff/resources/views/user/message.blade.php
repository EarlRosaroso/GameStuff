<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Message - GameStuff</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="auth-id" content="{{ auth()->id() }}">
    <meta name="chat-id" content="{{ $chatUser->id }}">
    <link rel="stylesheet" href="{{ asset('css/header.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            /* Gaming Marketplace Color Palette */
            --primary: #c42b48;
            --primary-dark: #a82439;
            --accent: #5c44a9;
            --accent-dark: #4a3690;
            --danger: #d9534f;
            --warning: #ffc107;
            
            /* Dark Theme Colors */
            --dark-bg: #19171b;
            --card-bg: #2a2730;
            --card-bg-light: #332e3c;
            --border: #3d3845;
            
            /* Text Colors */
            --text: #ffffff;
            --text-light: #e8e8eb;
            --text-muted: #a8a8b3;
            
            /* Design System */
            --radius: 12px;
            --radius-sm: 8px;
            --shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.6);
            --transition: all 0.2s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: var(--dark-bg);
            color: var(--text);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background elements */
        .bg-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .bg-element {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(196, 43, 72, 0.1) 0%, rgba(196, 43, 72, 0) 70%);
            animation: float 15s infinite linear;
        }

        .bg-element:nth-child(1) {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .bg-element:nth-child(2) {
            width: 150px;
            height: 150px;
            top: 70%;
            left: 80%;
            animation-delay: -5s;
        }

        .bg-element:nth-child(3) {
            width: 100px;
            height: 100px;
            top: 40%;
            left: 85%;
            animation-delay: -10s;
        }

        @keyframes float {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            animation: fadeIn 0.4s ease;
            position: relative;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Chat Container */
        .chat-container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            height: calc(100vh - 160px);
            display: flex;
            flex-direction: column;
        }

        /* Chat Header */
        .chat-header {
            background: var(--card-bg-light);
            border-bottom: 1px solid var(--border);
            padding: 20px 30px;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-title {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-avatar-link {
            text-decoration: none;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--accent);
            transition: var(--transition);
        }

        .user-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 0 16px rgba(92, 68, 169, 0.3);
        }

        .avatar-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(92,68,169,0.08), rgba(196,43,72,0.04));
            color: var(--text-light);
            font-size: 1.5rem;
            font-weight: 600;
            border-radius: 50%;
        }

        .avatar-placeholder i {
            font-size: 1.25rem;
            color: var(--text-muted);
        }

        .title-text h1 {
            font-family: 'Torus', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, var(--text) 0%, var(--text-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
        }

        .btn-primary:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        .btn-secondary {
            background: var(--card-bg);
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            box-shadow: 0 4px 12px rgba(217, 83, 79, 0.3);
        }

        .btn-danger:hover {
            background: #c9302c;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(217, 83, 79, 0.4);
        }

        /* Chat Main Area */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .messages-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 20px 30px;
            overflow: hidden;
        }

        #messages {
            flex: 1;
            overflow-y: auto;
            padding-right: 10px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            padding-bottom: 20px;
        }

        /* Message Bubbles */
        .sent, .received {
            display: flex;
            max-width: 70%;
            word-wrap: break-word;
            margin-bottom: 20px;
        }

        /* Received messages (from others) - align left */
        .received {
            align-self: flex-start;
        }

        /* Sent messages (from you) - align right */
        .sent {
            align-self: flex-end;
        }

        .sent .message-bubble, .received .message-bubble {
            max-width: 100%;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .message-bubble {
            background: var(--card-bg-light);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 16px 20px;
            position: relative;
            transition: var(--transition);
        }

        .sent .message-bubble {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            border-color: var(--accent);
        }

        .message-bubble:hover {
            box-shadow: var(--shadow);
        }

        .message-header {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Fix the avatar positioning in sent messages */
        .sent .user-info {
            flex-direction: row-reverse;
        }

        .avatar-link {
            text-decoration: none;
        }

        .message-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            overflow: hidden;
            border: 1px solid var(--border);
        }

        .avatar-image-small {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-placeholder-small {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(92,68,169,0.08), rgba(196,43,72,0.04));
            color: var(--text-light);
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: 50%;
        }

        .avatar-placeholder-small i {
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        .username {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .username.you {
            color: rgba(255, 255, 255, 0.9);
        }

        .username.other {
            color: var(--primary);
        }

        .message-content {
            font-size: 1rem;
            line-height: 1.5;
            color: var(--text-light);
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        .sent .message-content {
            color: white;
        }

        .message-footer {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
        }

        .timestamp {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .sent .timestamp {
            color: rgba(255, 255, 255, 0.7);
        }

        .seen-indicator {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.7);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 5rem;
            margin-bottom: 24px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-family: 'Torus', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--text);
        }

        .empty-state p {
            color: var(--text-muted);
            font-size: 1rem;
            line-height: 1.6;
        }

        /* Typing Indicator */
        .typing-indicator {
            display: none;
            padding: 10px 20px;
            color: var(--text-muted);
            font-style: italic;
            font-size: 0.9rem;
            align-self: flex-start;
        }

        .typing-indicator i {
            margin-right: 8px;
            color: var(--primary);
        }

        /* Message Input */
        .input-container {
            padding: 20px 30px;
            border-top: 1px solid var(--border);
            background: var(--card-bg-light);
        }

        .input-group {
            display: flex;
            gap: 12px;
            align-items: flex-end;
        }

        #messageInput {
            flex: 1;
            padding: 16px 20px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            font-size: 1rem;
            resize: none;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            max-height: 120px;
            min-height: 50px;
        }

        #messageInput:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(196, 43, 72, 0.15);
        }

        #sendBtn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 16px 24px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: white;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: 0 4px 12px rgba(92, 68, 169, 0.3);
            height: 50px;
        }

        #sendBtn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(92, 68, 169, 0.4);
        }

        #sendBtn:disabled {
            background: var(--card-bg-light);
            color: var(--text-muted);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Alert/Notice */
        .alert {
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            margin-top: 12px;
            font-size: 0.9rem;
            display: none;
        }

        .alert-warning {
            background: rgba(255, 193, 7, 0.15);
            border: 1px solid rgba(255, 193, 7, 0.3);
            color: var(--warning);
        }

        .alert-info {
            background: rgba(92, 68, 169, 0.15);
            border: 1px solid rgba(92, 68, 169, 0.3);
            color: var(--accent);
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        ::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary);
        }

        /* Utility Classes */
        .hidden {
            display: none !important;
        }

        /* Custom font for Torus */
        @font-face {
            font-family: 'Torus';
            src: url('https://ext.same-assets.com/73163599/1741113468.bin') format('woff2');
            font-weight: 400;
            font-display: swap;
        }

        @font-face {
            font-family: 'Torus';
            src: url('https://ext.same-assets.com/73163599/1136468793.bin') format('woff2');
            font-weight: 600;
            font-display: swap;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .sent, .received {
                max-width: 80%;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }

            .chat-container {
                height: calc(100vh - 140px);
            }

            .chat-header {
                padding: 16px 20px;
            }

            .header-content {
                flex-direction: column;
                gap: 16px;
                align-items: flex-start;
            }

            .header-actions {
                width: 100%;
                justify-content: space-between;
            }

            .btn {
                flex: 1;
                justify-content: center;
            }

            .messages-container {
                padding: 16px 20px;
            }

            .sent, .received {
                max-width: 90%;
            }

            .input-container {
                padding: 16px 20px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            
            .container {
                padding: 0;
            }

            .chat-container {
                height: calc(100vh - 120px);
            }

            .chat-header {
                padding: 12px 16px;
            }

            .chat-title {
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }

            .title-text h1 {
                font-size: 1.4rem;
            }

            .header-actions {
                flex-direction: column;
            }

            .messages-container {
                padding: 12px 16px;
            }

            .sent, .received {
                max-width: 95%;
            }

            .input-container {
                padding: 12px 16px;
            }

            .input-group {
                flex-direction: column;
            }

            #sendBtn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Animated background elements -->
    <div class="bg-elements">
        <div class="bg-element"></div>
        <div class="bg-element"></div>
        <div class="bg-element"></div>
    </div>

    <x-left-navigation />
    <!-- Main container -->
    <div class="container">
        <!-- Header Section -->
        <x-header />

        <!-- Chat Container -->
        <div class="chat-container">
            <!-- Chat Header -->
            <div class="chat-header">
                <div class="header-content">
                    <div class="chat-title">
                        <a href="{{ route('profile.public', $chatUser->username) }}" class="user-avatar-link">
                            <div class="user-avatar">
                                @if($chatUser->profile && $chatUser->profile->profile_picture)
                                    <img src="{{ asset('storage/' . $chatUser->profile->profile_picture) }}" 
                                         alt="{{ $chatUser->username }}" 
                                         class="avatar-image"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
                                    <div class="avatar-placeholder" style="display: none;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                @else
                                    <div class="avatar-placeholder">
                                        <i class="fas fa-user"></i>
                                    </div>
                                @endif
                            </div>
                        </a>
                        <div class="title-text">
                            <h1>Chat with {{ $chatUser->username }}</h1>
                        </div>
                    </div>
                    <div class="header-actions">
                        <form id="blockForm" method="POST" action="{{ route('block.user') }}">
                            @csrf
                            <input type="hidden" name="blocked_id" value="{{ $chatUser->id }}">
                        </form>

                        <button id="blockBtn" class="btn btn-{{ $blockedByMe ? 'danger' : 'primary' }}" 
                                onclick="event.preventDefault(); document.getElementById('blockForm').submit();">
                            <i class="fas fa-user-slash"></i>
                            {{ $blockedByMe ? 'Unblock User' : 'Block User' }}
                        </button>
                        <button class="btn btn-primary" onclick="window.location.reload()">
                            <i class="fas fa-sync-alt"></i>
                            Refresh
                        </button>
                    </div>
                </div>
            </div>

            <!-- Chat Main Area -->
            <div class="chat-main">
                <div class="messages-container">
                    <div id="messages">
                        @if($messages->count() > 0)
                            @foreach ($messages as $msg)
                                @php
                                    $isYou = $msg->sender_id == $authUserId;
                                    $messageUser = $isYou ? auth()->user() : $chatUser;
                                    $created = \Carbon\Carbon::parse($msg->created_at);

                                    if ($created->isToday()) {
                                        $time = 'Today ' . $created->format('H:i');
                                    } elseif ($created->isYesterday()) {
                                        $time = 'Yesterday ' . $created->format('H:i');
                                    } else {
                                        $time = $created->format('M d H:i');
                                    }

                                    $seenAt = $msg->seen_at ? \Carbon\Carbon::parse($msg->seen_at) : null;
                                @endphp

                                <div class="{{ $isYou ? 'sent' : 'received' }}">
                                    <div class="message-bubble">
                                        <div class="message-header">
                                            <div class="user-info">
                                                @if(!$isYou)
                                                    <a href="{{ route('profile.public', $chatUser->username) }}" class="avatar-link">
                                                        <div class="message-avatar">
                                                            @if($chatUser->profile && $chatUser->profile->profile_picture)
                                                                <img src="{{ asset('storage/' . $chatUser->profile->profile_picture) }}" 
                                                                     alt="{{ $chatUser->username }}" 
                                                                     class="avatar-image-small"
                                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
                                                                <div class="avatar-placeholder-small" style="display: none;">
                                                                    <i class="fas fa-user"></i>
                                                                </div>
                                                            @else
                                                                <div class="avatar-placeholder-small">
                                                                    <i class="fas fa-user"></i>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </a>
                                                @endif
                                                <span class="username {{ $isYou ? 'you' : 'other' }}">
                                                    {{ $isYou ? 'You' : $chatUser->username }}
                                                </span>
                                                @if($isYou)
                                                    <a href="{{ route('profile.public', auth()->user()->username) }}" class="avatar-link">
                                                        <div class="message-avatar you-avatar">
                                                            @if(auth()->user()->profile && auth()->user()->profile->profile_picture)
                                                                <img src="{{ asset('storage/' . auth()->user()->profile->profile_picture) }}" 
                                                                     alt="You" 
                                                                     class="avatar-image-small"
                                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
                                                                <div class="avatar-placeholder-small" style="display: none;">
                                                                    <i class="fas fa-user"></i>
                                                                </div>
                                                            @else
                                                                <div class="avatar-placeholder-small">
                                                                    <i class="fas fa-user"></i>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="message-content">
                                            {{ $msg->message }}
                                        </div>
                                        <div class="message-footer">
                                            <span class="timestamp">{{ $time }}</span>
                                            @if ($isYou && $seenAt)
                                                <span class="seen-indicator">
                                                    · Seen at {{ $seenAt->isToday() ? 'Today ' . $seenAt->format('H:i') : $seenAt->format('M d H:i') }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="empty-state">
                                <i class="fas fa-comments"></i>
                                <h3>No messages yet</h3>
                                <p>Start a conversation with {{ $chatUser->username }}</p>
                            </div>
                        @endif
                    </div>

                    <!-- Typing Indicator -->
                    <div class="typing-indicator" id="typingIndicator">
                        <i class="fas fa-ellipsis-h"></i>
                        {{ $chatUser->username }} is typing...
                    </div>

                    <!-- Message Input -->
                    <div class="input-container">
                        <div class="input-group">
                            <textarea 
                                id="messageInput" 
                                rows="1" 
                                placeholder="Type your message..." 
                                autofocus
                            ></textarea>
                            <button id="sendBtn">
                                <i class="fas fa-paper-plane"></i>
                                Send
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.socket.io/4.7.2/socket.io.min.js"></script>
    <script>
        // Messages page JavaScript
        document.addEventListener('DOMContentLoaded', () => {
            const user = @json(auth()->user());
            const recipient = @json($chatUser);
            const item = @json($item ?? null);
            const room = `chat_between_${Math.min(user.id, recipient.id)}_${Math.max(user.id, recipient.id)}`;

            const socket = io('http://localhost:3000');
            const msgBox = document.getElementById('messageInput');
            const sendBtn = document.getElementById('sendBtn');
            const messageArea = document.getElementById('messages');
            const blockBtn = document.getElementById('blockBtn');
            const blockForm = document.getElementById('blockForm');
            const typingIndicator = document.getElementById('typingIndicator');

            // Blade variables
            let blockedByMe = @json($blockedByMe);       // 1 if I blocked them
            let blockedMe   = @json($blockedMe);         // 1 if they blocked me
            let senderIsMuted = @json($senderIsMuted);   // 1 if *I* am muted by admin

            // Create or get notice div
            let notice = document.getElementById('blockNotice');
            if (!notice) {
                notice = document.createElement('div');
                notice.id = 'blockNotice';
                notice.className = 'alert mt-2';
                msgBox.parentNode.insertBefore(notice, msgBox);
            }

            // Function to update UI
            const updateBlockUI = () => {
                // --- If sender is globally muted, disable everything ---
                if (senderIsMuted == 1) {
                    msgBox.disabled = true;
                    sendBtn.disabled = true;
                    blockBtn.disabled = true; // optional
                    notice.innerHTML = 'You have been muted by the Admin.<br>Please check your email from: <br>gamestuffcs@gmail.com to see the reason.';
                    notice.className = 'alert alert-warning mt-2';
                    notice.style.display = 'block';
                    return; // exit early so other checks don't override
                }

                // --- Block button text ---
                if (blockedByMe == 1) {
                    blockBtn.innerHTML = '<i class="fas fa-user-slash"></i> Unblock User';
                    blockBtn.classList.replace('btn-primary', 'btn-danger');
                } else {
                    blockBtn.innerHTML = '<i class="fas fa-user-slash"></i> Block User';
                    blockBtn.classList.replace('btn-danger', 'btn-primary');
                }

                // --- Disable chat if blocked in either direction ---
                const disableChat = blockedByMe == 1 || blockedMe == 1;
                msgBox.disabled = disableChat;
                sendBtn.disabled = disableChat;

                // --- Notice for block ---
                if (blockedMe == 1) {
                    notice.textContent = 'You are blocked by this user.';
                    notice.className = 'alert alert-warning mt-2';
                    notice.style.display = 'block';
                } else if (blockedByMe == 1) {
                    notice.textContent = 'You blocked this user.';
                    notice.className = 'alert alert-info mt-2';
                    notice.style.display = 'block';
                } else {
                    notice.style.display = 'none';
                }

                // --- Block/unblock button always enabled ---
                blockBtn.disabled = false;
            };

            // Initialize UI
            updateBlockUI();

            // --- Handle block/unblock click ---
            blockBtn.addEventListener('click', (e) => {
                e.preventDefault();

                // Disable inputs temporarily to prevent multiple submits
                msgBox.disabled = true;
                sendBtn.disabled = true;
                blockBtn.disabled = true;

                // Submit block/unblock form
                blockForm.submit();
            });

            let typingTimer;
            const TYPING_TIMEOUT = 1000;

            const scrollToBottom = () => {
                setTimeout(() => {
                    messageArea.scrollTop = messageArea.scrollHeight;
                }, 50);
            };

            const getFormattedTime = () => {
                const now = new Date();
                const hourMinute = now.toLocaleTimeString([], {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });

                const today = new Date();
                const yesterday = new Date();
                yesterday.setDate(today.getDate() - 1);

                const msgDate = now.toDateString();

                if (msgDate === today.toDateString()) {
                    return `Today ${hourMinute}`;
                } else if (msgDate === yesterday.toDateString()) {
                    return `Yesterday ${hourMinute}`;
                } else {
                    const monthDay = now.toLocaleDateString(undefined, {
                        month: 'short',
                        day: '2-digit'
                    });
                    return `${monthDay} ${hourMinute}`;
                }
            };

            // Auto-resize textarea
            msgBox.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });

            // Typing indicators
            msgBox.addEventListener('input', () => {
                socket.emit('chat:typing', {
                    roomId: room,
                    userId: user.id,
                    username: user.username
                });

                clearTimeout(typingTimer);
                typingTimer = setTimeout(() => {
                    socket.emit('chat:stop_typing', {
                        roomId: room,
                        userId: user.id
                    });
                }, TYPING_TIMEOUT);
            });

            socket.on('chat:typing', ({ username }) => {
                if (username !== user.username) {
                    typingIndicator.style.display = 'block';
                    scrollToBottom();
                }
            });

            socket.on('chat:stop_typing', () => {
                typingIndicator.style.display = 'none';
            });

            let lastSeenMessageIndex = -1;

            const emitSeenIfLastFromOther = () => {
                const messages = messageArea.querySelectorAll('.received, .sent');
                if (messages.length === 0) return;

                const lastIndex = messages.length - 1;
                const last = messages[lastIndex];
                const isFromOtherUser = last.classList.contains('received');

                if (isFromOtherUser && lastIndex !== lastSeenMessageIndex) {
                    socket.emit('chat:seen', {
                        userId: user.id,
                        otherUserId: recipient.id,
                        roomId: room
                    });

                    fetch('/messages/mark-seen', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({
                            user_id: user.id,
                            other_user_id: recipient.id,
                            item_id: item?.id ?? null
                        })
                    }).catch(err => console.error('❌ Failed to save seen time:', err));

                    lastSeenMessageIndex = lastIndex;
                }
            };

            msgBox.addEventListener('focus', () => {
                const messages = messageArea.querySelectorAll('.received, .sent');
                if (messages.length === 0) return;

                const last = messages[messages.length - 1];
                const isFromOtherUser = last.classList.contains('received');

                if (isFromOtherUser) {
                    emitSeenIfLastFromOther();
                }
            });

            scrollToBottom();

            // Socket connection and room joining
            socket.on('connect', () => {
                console.log('✅ Connected to socket server');
                socket.emit('chat:join', {
                    userId: user.id,
                    otherUserId: recipient.id,
                    roomId: room
                });
            });

            socket.on('disconnect', () => {
                console.log('❌ Disconnected from socket server');
            });

            socket.on('connect_error', (error) => {
                console.error('❌ Socket connection error:', error);
            });

            // FIXED: Send message function
            sendBtn.addEventListener('click', async () => {
                const msg = msgBox.value.trim();
                if (!msg) return;

                // Immediately add message to UI
                const emptyState = messageArea.querySelector('.empty-state');
                if (emptyState) {
                    emptyState.remove();
                }

                const div = document.createElement('div');
                div.className = 'sent';

                const sentAt = getFormattedTime();

                div.innerHTML = `
                    <div class="message-bubble">
                        <div class="message-header">
                            <div class="user-info">
                                <span class="username you">
                                    You
                                </span>
                                <a href="{{ route('profile.public', auth()->user()->username) }}" class="avatar-link">
                                    <div class="message-avatar you-avatar">
                                        @if(auth()->user()->profile && auth()->user()->profile->profile_picture)
                                            <div class="avatar-placeholder-small">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        @else
                                            <div class="avatar-placeholder-small">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        @endif
                                    </div>
                                </a>
                            </div>
                        </div>
                        <div class="message-content">${msg}</div>
                        <div class="message-footer">
                            <span class="timestamp">${sentAt}</span>
                            <span class="seen-indicator"></span>
                        </div>
                    </div>
                `;
                messageArea.appendChild(div);
                
                // Clear input and reset height
                const originalMessage = msgBox.value;
                msgBox.value = '';
                msgBox.style.height = 'auto';
                scrollToBottom();

                // Stop typing indicator
                socket.emit('chat:stop_typing', {
                    roomId: room,
                    userId: user.id
                });

                // Send to server and socket
                const payload = {
                    sender_id: user.id,
                    receiver_id: recipient.id,
                    item_id: item?.id ?? null,
                    message: originalMessage
                };

                try {
                    const res = await fetch('/messages/store', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify(payload)
                    });

                    const text = await res.text();
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch (err) {
                        console.error('❌ Response was not valid JSON:', text);
                        return;
                    }

                    if (data.success) {
                        console.log('✅ Message saved, emitting via socket');
                        // Emit the message via socket for real-time delivery
                        socket.emit('chat:send', {
                            roomId: room,
                            senderId: user.id,
                            senderUsername: user.username,
                            receiverId: recipient.id,
                            message: originalMessage,
                            timestamp: new Date().toISOString()
                        });
                    } else {
                        console.error('❌ Message not saved:', data);
                        // Optional: Remove the message from UI if save failed
                        div.remove();
                        msgBox.value = originalMessage;
                    }
                } catch (err) {
                    console.error('❌ Fetch error:', err);
                    // Optional: Remove the message from UI if request failed
                    div.remove();
                    msgBox.value = originalMessage;
                }
            });

            msgBox.addEventListener('keydown', e => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendBtn.click();
                }
            });

            // FIXED: Improved message receiving - REMOVED DUPLICATE CHECK
            socket.on('chat:receive', (data) => {
                console.log('📨 Received message via socket:', data);
                
                const { message, senderId, senderUsername } = data;
                
                // Don't show our own messages (they're already displayed)
                if (senderId === user.id) {
                    console.log('⏩ Skipping own message');
                    return;
                }

                // Hide typing indicator
                typingIndicator.style.display = 'none';

                // Clear empty state if it exists
                const emptyState = messageArea.querySelector('.empty-state');
                if (emptyState) {
                    emptyState.remove();
                }

                // REMOVED: Duplicate message check - allow same messages to be displayed
                console.log('✅ Displaying message (duplicates allowed)');

                const div = document.createElement('div');
                div.className = 'received';

                const receivedAt = getFormattedTime();

                div.innerHTML = `
                    <div class="message-bubble">
                        <div class="message-header">
                            <div class="user-info">
                                <a href="{{ route('profile.public', $chatUser->username) }}" class="avatar-link">
                                    <div class="message-avatar">
                                        @if($chatUser->profile && $chatUser->profile->profile_picture)
                                            <div class="avatar-placeholder-small">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        @else
                                            <div class="avatar-placeholder-small">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        @endif
                                    </div>
                                </a>
                                <span class="username other">
                                    ${senderUsername || '{{ $chatUser->username }}'}
                                </span>
                            </div>
                        </div>
                        <div class="message-content">${message}</div>
                        <div class="message-footer">
                            <span class="timestamp">${receivedAt}</span>
                        </div>
                    </div>
                `;
                messageArea.appendChild(div);
                scrollToBottom();

                // Mark as seen if user is focused on input
                if (document.activeElement === msgBox) {
                    emitSeenIfLastFromOther();
                }
            });

            // Real-time "seen" indicator
            socket.on('chat:seen', ({ seenBy, roomId, seenAt }) => {
                console.log('👀 Received seen event', { seenBy, roomId, seenAt });

                // Don't show seen to yourself
                if (seenBy === user.id) return;

                const lastMessage = document.querySelector('.sent:last-child');
                if (!lastMessage) return;

                const indicator = lastMessage.querySelector('.seen-indicator');
                if (!indicator) return;

                // Prevent overriding if already shown
                if (indicator.textContent.trim() !== '') return;

                // Format time
                const parsedTime = new Date(seenAt);
                const now = new Date();

                const formatted = parsedTime.toDateString() === now.toDateString()
                    ? `· Seen at Today ${parsedTime.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false })}`
                    : `· Seen at ${parsedTime.toLocaleDateString()} ${parsedTime.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false })}`;

                indicator.textContent = formatted;
            });

            // Focus message input on load
            msgBox.focus();
        });
    </script>
</body>
</html>