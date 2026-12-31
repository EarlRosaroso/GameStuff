{{-- Plain text, so nothing is escaped --}}
GameStuff

{!! $heading !!}

{!! isset($username) ? "Hi {$username}," : 'Hi,' !!}

{!! implode("\n\n", $lines) !!}

@if ($code)
{!! $code !!}

The code expires in {{ \App\Services\OneTimeCode::LIFETIME / 60 }} minutes. Never share it.

@endif
@if ($note)
{!! $note !!}

@endif
--
Questions? Write to {{ config('app.contact_email') }}
{!! config('app.url') !!}
