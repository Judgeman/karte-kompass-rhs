<x-layout title="Bestenlisten">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <div class="title-row">
        <h1>Bestenlisten</h1>
        <p class="actions"><a class="button" href="{{ route('admin.leaderboards.create') }}">Neue Bestenliste</a></p>
    </div>

    <section class="card">
        <p class="help">Jede Bestenliste hat einen eigenen Link. Wer ihn kennt, sieht Namen, Punkte und Anzahl der Abzeichen der ausgewählten Personen. Eine Anmeldung ist nur nötig, wenn du sie einschaltest.</p>
        @if ($leaderboards->isEmpty())
            <p>Noch keine Bestenlisten.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Titel</th><th class="num">Personen</th><th>Link</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
                    <tbody>
                    @foreach ($leaderboards as $leaderboard)
                        <tr>
                            <td><a href="{{ route('admin.leaderboards.edit', $leaderboard) }}">{{ $leaderboard->title }}</a></td>
                            <td class="num">{{ $leaderboard->users_count }}</td>
                            <td>{{ ! $leaderboard->is_active ? 'Aus' : ($leaderboard->requires_login ? 'An, mit Anmeldung' : 'An, ohne Anmeldung') }}</td>
                            <td class="row-actions">
                                @if ($leaderboard->is_active)
                                    <button type="button" class="link action" data-copy="{{ $leaderboard->link() }}">Link kopieren</button>
                                    <a href="{{ $leaderboard->link() }}">Ansehen</a>
                                @endif
                                <form method="post" action="{{ route('admin.leaderboards.destroy', $leaderboard) }}" data-confirm="„{{ $leaderboard->title }}“ löschen? Der Link funktioniert dann nicht mehr.">
                                    @csrf @method('DELETE')<button class="link danger">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layout>
