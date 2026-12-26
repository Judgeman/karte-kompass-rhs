<x-layout :title="$pending === [] ? 'Update und Sicherung' : 'Datenbank aktualisieren'">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    @if ($pending !== [])
        <section class="card medium">
            <h1>Datenbank aktualisieren</h1>
            <p>Du hast eine neue Version hochgeladen, die Datenbank passt noch nicht dazu. Bis du sie aktualisierst, sehen alle anderen eine Hinweisseite.</p>
            <p>Benutzer, Aufgaben und Punkte bleiben erhalten.
                {{ $canBackUp ? 'Vorher legt die App automatisch eine Sicherung an.' : 'Sichere deine Datenbank vorher, zum Beispiel mit phpMyAdmin.' }}</p>
            <p class="help">Starte erst, wenn alle Dateien fertig hochgeladen sind.</p>
            <form method="post" action="{{ route('admin.update.run') }}">
                @csrf
                <button class="button">Datenbank aktualisieren</button>
            </form>
        </section>
    @else
        <h1>Update und Sicherung</h1>
        @if ($rolledBack)
            <p class="notice bad" role="alert">{{ $rolledBack }}</p>
        @endif

        <x-new-tasks />

        <section class="card">
            <h2>Update</h2>
            <p>Es läuft Version {{ config('app.version') }}.</p>
            @if ($plan)
                @php($changes = count($plan['install']) + count($plan['remove']))
                <h3>Paket mit Version {{ $plan['version'] }} vom {{ $plan['built'] }}</h3>
                @if ($plan['problems'] !== [])
                    @foreach ($plan['problems'] as $problem)
                        <p class="error">{{ $problem }}</p>
                    @endforeach
                    @if ($plan['unwritable'] !== [])
                        <p>Betroffen: {{ implode(', ', array_map(fn ($folder) => $folder === '.' ? 'Hauptordner' : $folder, array_slice($plan['unwritable'], 0, 5))) }}{{ count($plan['unwritable']) > 5 ? ' und '.(count($plan['unwritable']) - 5).' weitere Ordner' : '' }}.
                            Mit Kommandozeile gibst du die Dateien einmalig frei, danach lädst du diese Seite neu:</p>
                        <pre><code>sudo chown -R {{ $phpUser }} {{ base_path() }}</code></pre>
                    @endif
                @elseif ($changes === 0)
                    <p>Alle Dateien sind schon auf diesem Stand, es gibt nichts zu tun.</p>
                @else
                    <ul>
                        <li>Programmdateien: {{ count($plan['install']) - count($plan['added']) }} geändert, {{ count($plan['added']) }} neu, {{ count($plan['remove']) }} entfallen</li>
                        <li>Datenbank: {{ $plan['migrations'] > 0 ? 'wird angepasst' : 'keine Änderung nötig' }}</li>
                        <li>Unberührt bleiben Benutzer, Punkte, Aufgaben, Folien und die Einstellungen in <code>.env</code></li>
                    </ul>
                    @if ($plan['modified'] !== [])
                        <p class="notice">Diese Dateien wurden auf dem Server von Hand geändert und werden ersetzt: {{ implode(', ', $plan['modified']) }}. Hol sie dir vorher per SFTP, wenn du die Änderungen behalten willst.</p>
                    @endif
                    <p>{{ $canBackUp ? 'Zuerst legt die App eine Sicherung an.' : 'Deine Datenbank kann die App nicht selbst sichern. Mach das vorher, zum Beispiel mit phpMyAdmin.' }}
                        Während des Updates sehen alle anderen kurz eine Hinweisseite. Geht etwas schief, kommt die jetzige Version zurück.</p>
                    <form data-update-start data-start="{{ route('admin.update.start') }}" data-finish="{{ route('admin.update.finish') }}" data-done="{{ route('admin.update.show') }}">
                        @csrf
                        <x-field name="password" label="Dein Passwort zur Bestätigung" type="password" autocomplete="current-password" required />
                        <button class="button">Jetzt aktualisieren</button>
                        <p data-update-status role="status" hidden></p>
                    </form>
                @endif
                <form class="discard" method="post" action="{{ route('admin.update.discard') }}">
                    @csrf @method('DELETE')
                    <button class="link action">Paket verwerfen</button>
                </form>
            @else
                @if ($packageError)
                    <p class="error">{{ $packageError }}</p>
                @endif
                <form data-update-upload data-url="{{ route('admin.update.upload') }}" data-part-bytes="{{ $partBytes }}">
                    @csrf
                    <div class="field">
                        <label for="package">Update-Paket (Zip-Datei)</label>
                        <input id="package" type="file" accept=".zip,application/zip" required aria-describedby="package-help">
                        <p class="help" id="package-help">Lade die Datei so hoch, wie du sie bekommen hast. Danach siehst du, was sich ändert, und startest das Update. Nimm nur Pakete aus einer Quelle, der du vertraust: Ein Paket kann alles in der App verändern.</p>
                    </div>
                    <progress max="100" value="0" aria-label="Hochgeladen" hidden></progress>
                    <button class="button">Hochladen und prüfen</button>
                    <p data-update-status role="status" hidden></p>
                </form>
            @endif
        </section>

        <section class="card">
            <h2>Sicherungen</h2>
            <p>{{ $canBackUp
                ? 'Eine Sicherung enthält die Datenbank mit Benutzern, Punkten und Aufgaben sowie die Bilder der Folien.'
                : 'Eine Sicherung enthält hier nur die Bilder der Folien. Deine Datenbank sicherst du selbst, zum Beispiel mit phpMyAdmin.' }}
                Vor jedem Update legt die App selbst eine an, die letzten 10 automatischen bleiben erhalten.</p>
            <form method="post" action="{{ route('admin.backups.store') }}">@csrf<button class="button secondary">Jetzt sichern</button></form>
            @if ($backups !== [])
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Zeitpunkt</th><th>Art</th><th class="num">Größe</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
                        <tbody>
                        @foreach ($backups as $backup)
                            <tr>
                                <td>{{ $backup['time']->format('d.m.Y, H:i') }} Uhr</td>
                                <td>{{ $backup['automatic'] ? 'Automatisch' : 'Von Hand' }}</td>
                                <td class="num">{{ number_format(max($backup['size'] / 1048576, .1), 1, ',', '.') }} MB</td>
                                <td class="row-actions">
                                    <a href="{{ route('admin.backups.download', $backup['name']) }}">Herunterladen</a>
                                    <a href="{{ route('admin.backups.confirm-restore', $backup['name']) }}">Wiederherstellen</a>
                                    <form method="post" action="{{ route('admin.backups.destroy', $backup['name']) }}" data-confirm="Sicherung vom {{ $backup['time']->format('d.m.Y, H:i') }} Uhr löschen?">
                                        @csrf @method('DELETE')<button class="link action">Löschen</button></form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="help">Heruntergeladene Sicherungen enthalten Namen und E-Mail-Adressen, bewahr sie sicher auf. Die Datei <code>.env</code> ist nicht dabei. Sichere sie getrennt, ohne ihren Schlüssel lassen sich die E-Mail-Einstellungen nicht mehr lesen.</p>
        </section>
        <script defer src="{{ asset('js/update.js') }}?v={{ filemtime(public_path('js/update.js')) }}"></script>
    @endif
</x-layout>
