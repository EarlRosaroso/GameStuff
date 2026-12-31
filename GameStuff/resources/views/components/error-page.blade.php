@props(['code', 'title'])

{{-- No layout, auth, session or database: this page also has to show when those are down --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - GameStuff</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app app-guest">
    <div class="page">
        <header class="topbar">
            <x-brand href="{{ url('/') }}" />
        </header>
        <main class="main">
            <div class="empty-state">
                <p>Error {{ $code }}</p>
                <h1>{{ $title }}</h1>
                <p>{{ $slot }}</p>
                <a class="btn primary" href="{{ url('/') }}">Go to the home page</a>
            </div>
        </main>
        <x-footer />
    </div>
</div>
</body>
</html>
