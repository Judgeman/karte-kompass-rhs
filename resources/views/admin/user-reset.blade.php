<x-layout title="Fortschritt zurücksetzen">
    <p class="back"><a href="{{ route('admin.users.index') }}">Benutzer</a></p>
    <section class="card medium">
        <h1>Fortschritt zurücksetzen</h1>
        @if (! $user->hasProgress())
            <p>{{ $user->name }} hat noch keine Aufgabe bearbeitet, es gibt nichts zurückzusetzen.</p>
        @else
            <p><strong>{{ $user->name }}</strong> ({{ $user->email }}) fängt danach wieder bei null an und kann alle Aufgaben noch einmal lösen. Gelöscht werden:</p>
            <ul>
                <li>Punkte: {{ $user->totalPoints() }}</li>
                <li>Gelöste Aufgaben: {{ $user->solutions()->count() }}</li>
                <li>Gegebene Antworten samt Fehlversuchen: {{ $user->attempts()->count() }}</li>
                <li>Genutzte Lösungshilfen: {{ $user->hintUses()->count() }}</li>
            </ul>
            <p>Das Konto selbst bleibt bestehen. <strong>Rückgängig machen lässt sich das nicht.</strong></p>
            <form method="post" action="{{ route('admin.users.reset', $user) }}">
                @csrf @method('DELETE')
                <label class="check"><input type="checkbox" name="confirmed" value="1" required> Ja, Punkte und Antworten von {{ $user->name }} löschen</label>
                @error('confirmed')<p class="error">{{ $message }}</p>@enderror
                <p class="actions centered">
                    <button class="button">Zurücksetzen</button>
                    <a href="{{ route('admin.users.index') }}">Abbrechen</a>
                </p>
            </form>
        @endif
    </section>
</x-layout>
