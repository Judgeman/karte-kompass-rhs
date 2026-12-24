<x-layout title="Anmelden">
    <form class="card narrow" method="post" action="{{ route('login') }}">
        @csrf
        <h1>Anmelden</h1>
        <x-field name="email" label="E-Mail-Adresse" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Passwort" type="password" autocomplete="current-password" required />
        <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Angemeldet bleiben</label>
        <button class="button">Anmelden</button>
        <p class="help"><a href="{{ route('password.request') }}">Passwort vergessen?</a></p>
        <p class="help">Noch kein Konto? <a href="{{ route('register') }}">Jetzt anlegen</a></p>
    </form>
</x-layout>
