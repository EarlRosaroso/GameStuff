@props(['end'])

@php
    $minutes = max(1, now()->diffInMinutes($end));
    $hours = intdiv($minutes, 60);
@endphp

{{ $hours >= 24 ? intdiv($hours, 24) . 'd ' . $hours % 24 . 'h' : $hours . 'h ' . $minutes % 60 . 'm' }}
