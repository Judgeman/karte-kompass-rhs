<x-layout title="Verwaltung">
    <div class="title-row">
        <h1>Verwaltung</h1>
        <p class="actions">
            <a class="button" href="{{ route('admin.tasks.create') }}">Neue Aufgabe</a>
            <a class="button secondary" href="{{ route('admin.categories.create') }}">Neue Kategorie</a>
            <a class="button secondary" href="{{ route('admin.decks.index') }}">Folien</a>
            <a class="button secondary" href="{{ route('admin.users.index') }}">Benutzer</a>
            <a class="button secondary" href="{{ route('admin.leaderboards.index') }}">Bestenlisten</a>
            <a class="button secondary" href="{{ route('admin.mail.edit') }}">E-Mail</a>
            <a class="button secondary" href="{{ route('admin.transfer.show') }}">Import und Export</a>
            <a class="button secondary" href="{{ route('admin.update.show') }}">Update und Sicherung</a>
        </p>
    </div>

    @if ($pendingCount > 0)
        <p class="notice">
            {{ $pendingCount === 1 ? 'Eine Person wartet' : "$pendingCount Personen warten" }} auf Freigabe.
            <a href="{{ route('admin.users.index') }}">Zur Freigabeliste</a>
        </p>
    @endif

    <x-new-tasks />

    @forelse ($categories as $category)
        <section class="card">
            <div class="title-row">
                <h2>{{ $category->name }}</h2>
                <p class="row-actions">
                    <a href="{{ route('admin.tasks.create', ['kategorie' => $category->id]) }}">Aufgabe hinzufügen</a>
                    <a href="{{ route('admin.categories.edit', $category) }}">Kategorie bearbeiten</a>
                </p>
            </div>
            @if ($category->tasks->isEmpty())
                <p class="help">Noch keine Aufgaben.</p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Aufgabe</th><th>Ort</th><th>Typ</th><th>Status</th><th class="num">Punkte</th><th class="num">Gelöst von</th></tr></thead>
                        <tbody>
                        @foreach ($category->tasks as $task)
                            <tr>
                                <td><a href="{{ route('admin.tasks.edit', $task) }}">{{ $task->title }}</a></td>
                                <td>{{ $task->location }}</td>
                                <td>{{ $task->type->label() }}</td>
                                <td>{{ $task->is_published ? 'Veröffentlicht' : 'Entwurf' }}</td>
                                <td class="num">{{ $task->points }}</td>
                                <td class="num">{{ $task->solutions_count }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @empty
        <p class="card">Lege zuerst eine Kategorie an, dann kannst du Aufgaben einstellen.</p>
    @endforelse
</x-layout>
