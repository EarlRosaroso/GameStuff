@props(['user', 'mine', 'text' => '', 'time' => '', 'seen' => ''])

{{-- Also the <template> of the messages that arrive live, so both look the same --}}
<div class="bubble {{ $mine ? 'sent' : 'received' }}">
    <a class="item-seller" href="{{ route('profile.public', $user->username) }}">
        <span class="avatar" aria-hidden="true">
            {{ Str::upper(Str::substr($user->username, 0, 1)) }}
            @if ($user->profile?->profile_picture)
                <img src="{{ asset('storage/' . $user->profile->profile_picture) }}" alt="" onerror="this.remove()">
            @endif
        </span>
        {{ $mine ? 'You' : $user->username }}
    </a>
    <p class="bubble-text">{{ $text }}</p>
    <p class="bubble-time"><span class="timestamp">{{ $time }}</span> <span class="seen-indicator">{{ $seen }}</span></p>
</div>
