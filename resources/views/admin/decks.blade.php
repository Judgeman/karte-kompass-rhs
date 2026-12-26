<x-layout title="Folien verwalten" :slides="true">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <h1>Folien verwalten</h1>

    <section class="card">
        <h2>Foliensätze</h2>
        @if ($decks->isEmpty())
            <p class="help">Noch keine Foliensätze. Leg einen an oder spiel eine Datei ein.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Titel</th><th class="num">Folien</th><th>Status</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
                    <tbody>
                    @foreach ($decks as $deck)
                        <tr>
                            <td><a href="{{ route('admin.decks.edit', $deck) }}">{{ $deck->title }}</a></td>
                            <td class="num">{{ $deck->slides_count }}</td>
                            <td>{{ $deck->is_published ? 'Veröffentlicht' : 'Entwurf' }}</td>
                            <td class="row-actions">
                                <a href="{{ route('decks.show', $deck) }}">Ansehen</a>
                                <form method="post" action="{{ route('admin.decks.duplicate', $deck) }}">@csrf<button class="link action">Duplizieren</button></form>
                                <a href="{{ route('admin.decks.export', $deck) }}">Herunterladen</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <form class="inline-form" method="post" action="{{ route('admin.decks.store') }}">
            @csrf
            <x-field name="title" label="Neuer Foliensatz" maxlength="255" placeholder="Titel" required />
            <button class="button">Anlegen</button>
        </form>
    </section>

    <section class="card">
        <h2>Foliensatz einspielen</h2>
        <form method="post" action="{{ route('admin.decks.import') }}" enctype="multipart/form-data" data-max-bytes="{{ $maxBytes }}">
            @csrf
            <div class="field">
                <label for="file">JSON-Datei</label>
                <input id="file" name="file" type="file" accept=".json,application/json" required aria-describedby="file-help">
                @error('file') <p class="error">{{ $message }}</p> @enderror
                <p class="error" data-too-large hidden>Die Datei ist zu groß für deinen Server. Nimm den Weg per SFTP.</p>
                <p class="help" id="file-help">Eine Datei, die du hier heruntergeladen hast, samt Bildern. Dein Server nimmt höchstens {{ number_format($maxBytes / 1048576, 1, ',', '.') }} MB an.
                    Größere Dateien legst du per SFTP in den Ordner <code>{{ $dropFolder }}</code>, dann erscheinen sie hier.</p>
            </div>
            <button class="button">Einspielen</button>
        </form>
        @foreach ($dropped as $name)
            <form class="dropped" method="post" action="{{ route('admin.decks.import') }}">
                @csrf <input type="hidden" name="dropped" value="{{ $name }}">
                <span>Per SFTP abgelegt: <strong>{{ $name }}</strong></span> <button class="button small">Einspielen</button>
            </form>
        @endforeach
    </section>
</x-layout>
