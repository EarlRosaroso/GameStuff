@props(['user', 'mine', 'id' => null, 'text' => '', 'time' => '', 'seen' => ''])

{{-- Also the <template> of the messages that arrive live, so both look the same --}}
<div class="bubble {{ $mine ? 'sent' : 'received' }}"@if ($id) data-id="{{ $id }}"@endif>
    <a class="item-seller" href="{{ route('profile.public', $user->username) }}">
        <x-avatar :user="$user" />
        {{ $mine ? 'You' : $user->username }}
    </a>
    <p class="bubble-text">{{ $text }}</p>
    <p class="bubble-time"><span class="timestamp">{{ $time }}</span> <span class="seen-indicator">{{ $seen }}</span></p>
</div>
