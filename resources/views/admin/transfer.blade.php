<x-layout title="Import und Export">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <h1>Import und Export</h1>

    @foreach (session('importResults', []) as $result)
        @if ($result['error'])
            <p class="notice bad" role="alert"><strong>{{ $result['file'] }}:</strong> Nichts eingespielt. {{ $result['error'] }}</p>
        @else
            <p class="notice good" role="status"><strong>{{ $result['file'] }}:</strong>
                {{ $result['created'] === 1 ? '1 Aufgabe' : "{$result['created']} Aufgaben" }} neu angelegt, {{ $result['skipped'] }} schon vorhanden.</p>
        @endif
    @endforeach

    <section class="card">
        <h2>Aufgaben einspielen</h2>
        <form method="post" action="{{ route('admin.transfer.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="files">JSON-Dateien</label>
                <input id="files" name="files[]" type="file" accept=".json,application/json" multiple required aria-describedby="files-help">
                @if ($errors->any())
                    <p class="error">{{ $errors->first() }}</p>
                @endif
                <p class="help" id="files-help">Bis zu 10 Dateien mit je höchstens 500 KB. Bestehende Kategorien und Aufgaben mit gleichem Namen bleiben unverändert.
                    Enthält eine Datei einen Fehler, wird aus ihr nichts übernommen.</p>
            </div>
            <button class="button">Einspielen</button>
        </form>
    </section>

    <section class="card">
        <h2>Aufgaben herunterladen</h2>
        @if ($categories->isEmpty())
            <p class="help">Noch keine Kategorien.</p>
        @else
            <p>Die Dateien enthalten auch Entwürfe und alle Lösungen, aber keine Benutzer und Punktestände.</p>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Kategorie</th><th class="num">Aufgaben</th><th><span class="sr-only">Datei</span></th></tr></thead>
                    <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td>{{ $category->name }}</td>
                            <td class="num">{{ $category->tasks_count }}</td>
                            <td class="num"><a href="{{ route('admin.transfer.export', $category) }}" aria-label="{{ $category->name }} herunterladen">Herunterladen</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="actions"><a class="button secondary" href="{{ route('admin.transfer.export-all') }}">Alle Kategorien in einer Datei</a></p>
        @endif
    </section>
</x-layout>
