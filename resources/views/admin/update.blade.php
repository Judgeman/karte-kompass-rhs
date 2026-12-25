<x-layout title="Datenbank aktualisieren">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <section class="card medium">
        <h1>Datenbank aktualisieren</h1>
        @if ($pending === [])
            <p>Die Datenbank ist aktuell, es gibt nichts zu tun.</p>
        @else
            <p>Du hast eine neue Version hochgeladen, die Datenbank passt noch nicht dazu. Bis du sie aktualisierst, sehen alle anderen eine Hinweisseite.</p>
            <p>Benutzer, Aufgaben und Punkte bleiben erhalten.
                {{ $canBackUp ? 'Vorher legt die App automatisch eine Sicherung an.' : 'Sichere deine Datenbank vorher, zum Beispiel mit phpMyAdmin.' }}</p>
            <p class="help">Starte erst, wenn alle Dateien fertig hochgeladen sind.</p>
            <form method="post" action="{{ route('admin.update.run') }}">
                @csrf
                <button class="button">Datenbank aktualisieren</button>
            </form>
        @endif
    </section>
</x-layout>
