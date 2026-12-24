<x-layout title="Konto anlegen">
    <form class="card narrow" method="post" action="{{ route('register') }}">
        @csrf
        <h1>Konto anlegen</h1>
        <x-field name="code" label="Einmal-Code (falls vorhanden)" :value="request('code')" autocomplete="off" maxlength="50"
            help="Ohne Code kommst du auf die Freigabeliste und kannst dich anmelden, sobald ein Admin dich freigibt." />
        <x-field name="name" label="Name" autocomplete="name" maxlength="255" required />
        <x-field name="email" label="E-Mail-Adresse" type="email" autocomplete="username" maxlength="255" required />
        <x-field name="password" label="Passwort" type="password" autocomplete="new-password" minlength="8" help="Mindestens 8 Zeichen" required />
        <x-field name="password_confirmation" label="Passwort wiederholen" type="password" autocomplete="new-password" required />
        <button class="button">Konto anlegen</button>
        <p class="help">Schon registriert? <a href="{{ route('login') }}">Anmelden</a></p>
    </form>
</x-layout>
