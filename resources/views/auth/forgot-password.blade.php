<x-layout title="Passwort vergessen">
    <form class="card narrow" method="post" action="{{ route('password.email') }}">
        @csrf
        <h1>Passwort vergessen</h1>
        <p>Gib deine E-Mail-Adresse ein. Du bekommst einen Link, über den du ein neues Passwort festlegst.</p>
        <x-field name="email" label="E-Mail-Adresse" type="email" autocomplete="username" required autofocus />
        <button class="button">Link anfordern</button>
        <p class="help"><a href="{{ route('login') }}">Zurück zur Anmeldung</a></p>
    </form>
</x-layout>
