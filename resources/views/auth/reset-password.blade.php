<x-layout title="Neues Passwort">
    <form class="card narrow" method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <h1>Neues Passwort</h1>
        <x-field name="email" label="E-Mail-Adresse" type="email" :value="$email" autocomplete="username" required />
        <x-field name="password" label="Neues Passwort" type="password" autocomplete="new-password" minlength="8" help="Mindestens 8 Zeichen" required autofocus />
        <x-field name="password_confirmation" label="Passwort wiederholen" type="password" autocomplete="new-password" required />
        <button class="button">Passwort speichern</button>
        <p class="help"><a href="{{ route('password.request') }}">Neuen Link anfordern</a></p>
    </form>
</x-layout>
