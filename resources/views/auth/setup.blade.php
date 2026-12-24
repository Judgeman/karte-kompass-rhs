<x-layout title="Einrichtung">
    <form class="card narrow" method="post" action="{{ route('setup') }}">
        @csrf
        <h1>Einrichtung</h1>
        <p>Es gibt noch keinen Admin. Lege jetzt dein Admin-Konto an. Diese Seite ist danach gesperrt.</p>
        <x-field name="name" label="Name" autocomplete="name" maxlength="255" required autofocus />
        <x-field name="email" label="E-Mail-Adresse" type="email" autocomplete="username" maxlength="255" required />
        <x-field name="password" label="Passwort" type="password" autocomplete="new-password" minlength="8" help="Mindestens 8 Zeichen" required />
        <x-field name="password_confirmation" label="Passwort wiederholen" type="password" autocomplete="new-password" required />
        <button class="button">Admin-Konto anlegen</button>
    </form>
</x-layout>
