<x-layout title="Sicherung wiederherstellen">
    <p class="back"><a href="{{ route('admin.update.show') }}">Update und Sicherung</a></p>
    <section class="card medium">
        <h1>Sicherung wiederherstellen</h1>
        <p>Die App geht zurück auf den Stand vom <strong>{{ $backup['time']->format('d.m.Y, H:i') }} Uhr</strong>. Das gilt für Benutzer, Punkte, Aufgaben, Folien und E-Mail-Einstellungen.</p>
        <p>Alles, was seitdem dazugekommen ist, verschwindet aus der App. Der jetzige Stand wird vorher automatisch gesichert. Danach musst du dich neu anmelden.</p>
        <form method="post" action="{{ route('admin.backups.restore', $backup['name']) }}">
            @csrf
            <x-field name="password" label="Dein Passwort zur Bestätigung" type="password" autocomplete="current-password" required />
            <p class="actions centered">
                <button class="button">Wiederherstellen</button>
                <a href="{{ route('admin.update.show') }}">Abbrechen</a>
            </p>
        </form>
    </section>
</x-layout>
