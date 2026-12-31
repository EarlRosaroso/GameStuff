<x-layout title="Messages - GameStuff">
    <div class="listing-header">
        <h1>Messages</h1>
    </div>

    @if ($conversations->isEmpty())
        <div class="empty-state">
            <h2>No messages yet</h2>
            <p>To start a conversation, open someone's profile and choose Message.</p>
        </div>
    @else
        <ul class="news">
            @foreach ($conversations as $conversation)
                @php
                    $last = $messages[$conversation->last_id];
                    $mine = $last->sender_id == auth()->id();
                    $other = $mine ? $last->receiver : $last->sender;
                @endphp
                <li @class(['news-item', 'unread' => $conversation->unread > 0])>
                    <a class="seller" href="{{ route('user.message', $other) }}">
                        <span class="icon-btn avatar" aria-hidden="true">
                            {{ Str::upper(Str::substr($other->username, 0, 1)) }}
                            @if ($other->profile?->profile_picture)
                                <img src="{{ asset('storage/' . $other->profile->profile_picture) }}" alt="" onerror="this.remove()">
                            @endif
                        </span>
                        <div>
                            <strong>{{ $other->username }}</strong>
                            @if ($conversation->unread > 0)
                                <span class="tag">{{ $conversation->unread }} new</span>
                            @endif
                            <p>{{ $mine ? 'You: ' : '' }}{{ Str::limit($last->message) }}</p>
                            <p class="muted">{{ $last->created_at?->diffForHumans() }} · {{ $last->created_at?->format('M j, Y g:i A') }}</p>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
        <x-page-links :pages="$conversations" />
    @endif
</x-layout>
