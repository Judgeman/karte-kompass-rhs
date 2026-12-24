<x-layout title="E-Mail">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <h1>E-Mail</h1>
    <p class="lead">Die App verschickt E-Mails für „Passwort vergessen“, bei einer Freigabe und an alle Admins, wenn sich jemand in die Freigabeliste einträgt.</p>

    @if (! $configured)
        <p class="notice">Der E-Mail-Versand ist noch nicht eingerichtet.</p>
    @elseif ($settings === null)
        <p class="notice">Gerade gelten die Werte aus der Datei <code>.env</code>. Was du hier speicherst, hat Vorrang.</p>
    @endif

    <form class="card medium" method="post" action="{{ route('admin.mail.update') }}">
        @csrf @method('PUT')
        <h2>SMTP-Server</h2>
        <x-field name="host" label="Server" :value="$settings['host'] ?? null" placeholder="smtp.example.com" maxlength="255" autocomplete="off" required />
        <div class="columns">
            <div class="field">
                <label for="encryption">Verschlüsselung</label>
                <select id="encryption" name="encryption" required>
                    @foreach (['starttls' => 'STARTTLS (meist Port 587)', 'smtps' => 'SSL/TLS (meist Port 465)', 'none' => 'Keine (nur im eigenen Netz)'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('encryption', $settings['encryption'] ?? 'starttls') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('encryption') <p class="error">{{ $message }}</p> @enderror
            </div>
            <x-field name="port" label="Port" type="number" min="1" max="65535" :value="$settings['port'] ?? 587" required />
        </div>
        <x-field name="username" label="Benutzername" :value="$settings['username'] ?? null" maxlength="255" autocomplete="off" help="Leer lassen, wenn der Server keine Anmeldung verlangt" />
        <x-field name="password" label="Passwort" type="password" maxlength="255" autocomplete="new-password"
            :help="$hasPassword ? 'Ein Passwort ist gespeichert. Leer lassen, um es zu behalten.' : null" />

        <h2>Absender</h2>
        <x-field name="from_address" label="E-Mail-Adresse" type="email" :value="$settings['from_address'] ?? null" maxlength="255" autocomplete="off" required />
        <x-field name="from_name" label="Name" :value="$settings['from_name'] ?? config('app.name')" maxlength="255" autocomplete="off" required />
        <button class="button">Speichern</button>
    </form>

    @if ($configured)
        <form class="card medium" method="post" action="{{ route('admin.mail.test') }}">
            @csrf
            <h2>Testen</h2>
            <p>Die Testnachricht geht an {{ auth()->user()->email }}. Links in E-Mails beginnen mit <strong>{{ config('app.url') }}</strong>
                (Wert <code>APP_URL</code> in der <code>.env</code>).</p>
            <button class="button secondary">Testnachricht senden</button>
        </form>
    @endif

    @if ($settings !== null)
        <form class="medium" method="post" action="{{ route('admin.mail.destroy') }}" data-confirm="E-Mail-Einstellungen samt Passwort löschen?">
            @csrf @method('DELETE')
            <button class="link danger">Einstellungen löschen</button>
        </form>
    @endif
</x-layout>
