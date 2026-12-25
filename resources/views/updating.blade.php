{{-- Bewusst ohne das gemeinsame Layout, weil es auf die Datenbank zugreift --}}
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gleich wieder da – {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="wrap">
        <section class="card medium">
            <h1>Gleich wieder da</h1>
            <p>{{ config('app.name') }} wird gerade aktualisiert. Versuch es in ein paar Minuten noch einmal, deine Punkte bleiben erhalten.</p>
            @guest
                <p class="help"><a href="{{ route('login') }}">Als Admin anmelden</a></p>
            @endguest
        </section>
    </main>
</body>
</html>
