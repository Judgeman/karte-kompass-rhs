@props(['title' => null, 'map' => false])
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @if ($map)
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
        <script defer src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
        <script defer src="{{ asset('js/utmref.js') }}?v={{ filemtime(public_path('js/utmref.js')) }}"></script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</head>
<body @if ($map) data-tiles="{{ json_encode(config('map')) }}" @endif>
<a class="skip" href="#inhalt">Zum Inhalt springen</a>
<header class="site-header">
    <div class="wrap">
        <a class="brand" href="{{ auth()->check() ? route('categories.index') : route('welcome') }}">
            <img src="{{ asset('favicon.svg') }}" alt="" width="28" height="28">{{ config('app.name') }}
        </a>
        <nav aria-label="Hauptnavigation">
            @auth
                <a href="{{ route('categories.index') }}" @if (request()->routeIs('categories.*', 'tasks.*')) aria-current="true" @endif>Aufgaben</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.*')) aria-current="true" @endif>Verwaltung</a>
                @endif
                <span class="score">{{ auth()->user()->totalPoints() }} Punkte</span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Abmelden</button></form>
            @else
                <a href="{{ route('login') }}">Anmelden</a>
                <a href="{{ route('register') }}">Registrieren</a>
            @endauth
        </nav>
    </div>
</header>
<main id="inhalt" class="wrap">
    @if (session('status'))
        <p class="notice good" role="status">{{ session('status') }}</p>
    @endif
    @if (session('error'))
        <p class="notice bad" role="alert">{{ session('error') }}</p>
    @endif
    {{ $slot }}
</main>
<footer class="site-footer wrap">
    {{ config('app.name') }} ·
    @auth
        <a href="{{ route('release-notes') }}">Version {{ config('app.version') }}</a>
    @else
        Version {{ config('app.version') }}
    @endauth
</footer>
</body>
</html>
