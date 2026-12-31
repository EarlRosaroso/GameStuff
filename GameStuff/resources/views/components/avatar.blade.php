@props(['user', 'tag' => 'span'])

{{-- The first letter stays behind the picture, for when there is none or it does not load --}}
<{{ $tag }} {{ $attributes->except('class') }} class="{{ trim($attributes->get('class') . ' avatar') }}"{!! $tag === 'span' ? ' aria-hidden="true"' : '' !!}>
    {{ Str::upper(Str::substr($user->username, 0, 1)) }}
    @if ($user->profile?->profile_picture)
        <img src="{{ asset('storage/' . $user->profile->profile_picture) }}" alt="" onerror="this.remove()">
    @endif
</{{ $tag }}>
