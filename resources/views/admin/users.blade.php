<x-layout title="Benutzer">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <h1>Benutzer</h1>

    <section class="card">
        <h2>Freigabeliste</h2>
        @if ($pending->isEmpty())
            <p class="help">Gerade wartet niemand auf eine Freigabe.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Name</th><th>E-Mail</th><th>Eingetragen am</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
                    <tbody>
                    @foreach ($pending as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->created_at->format('d.m.Y') }}</td>
                            <td class="row-actions">
                                <form method="post" action="{{ route('admin.users.approve', $user) }}">@csrf<button class="button small">Freigeben</button></form>
                                <form method="post" action="{{ route('admin.users.reject', $user) }}" data-confirm="Anfrage von {{ $user->name }} ablehnen und löschen?">
                                    @csrf @method('DELETE')<button class="link danger">Ablehnen</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <h2>Rangliste</h2>
        @if ($ranking->isEmpty())
            <p class="help">Noch hat niemand Punkte gesammelt.</p>
        @else
            <p class="help">Nur Admins sehen diese Liste. Wer noch keine Punkte hat, steht nur unter „Mitglieder“.
                Zum Teilen legst du eine <a href="{{ route('admin.leaderboards.index') }}">Bestenliste</a> an.</p>
            <x-ranking-ascent :$ranking />
            <ol class="ranking">
                @foreach ($ranking as ['rank' => $rank, 'user' => $user, 'points' => $points, 'badges' => $badges])
                    <li>
                        <span @class(['rank', 'top' => $rank <= 3])><span class="sr-only">Platz </span>{{ $rank }}</span>
                        <strong class="ranking-name">{{ $user->name }}@if ($user->is_admin) <small>Admin</small>@endif</strong>
                        <span class="points">{{ $points }} {{ $points === 1 ? 'Punkt' : 'Punkte' }}</span>
                        <div class="ranking-badges">
                            <p>{{ count($badges) }} von {{ count(App\Support\Badges::ALL) }} Abzeichen{{ $badges ? ': '.implode(', ', array_column($badges, 'title')) : '' }}</p>
                            @if ($badges)
                                <div class="medals" aria-hidden="true">@foreach ($badges as $peak => $badge)<span title="{{ $badge['title'] }} ({{ $peak }})"><x-badge :$peak /></span>@endforeach</div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <section class="card">
        <h2>Einmal-Codes</h2>
        <p class="help">Wer sich mit einem Code registriert, braucht keine Freigabe. Jeder Code gilt für ein Konto.</p>
        <form class="inline-form" method="post" action="{{ route('admin.invitations.store') }}">
            @csrf
            <x-field name="count" label="Anzahl" type="number" min="1" max="50" value="1" required />
            <x-field name="note" label="Notiz (optional)" maxlength="255" placeholder="z. B. Lehrgang Frühjahr" />
            <button class="button">Codes erstellen</button>
        </form>
        @if ($invitations->isNotEmpty())
            <p><a href="{{ route('admin.invitations.print') }}">Kärtchen mit QR-Codes drucken</a></p>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Offener Code</th><th>Notiz</th><th>Erstellt am</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
                    <tbody>
                    @foreach ($invitations as $invitation)
                        <tr>
                            <td><code>{{ $invitation->code }}</code></td>
                            <td>{{ $invitation->note }}</td>
                            <td>{{ $invitation->created_at->format('d.m.Y') }}</td>
                            <td class="row-actions">
                                <button type="button" class="link action" data-copy="{{ $invitation->link() }}">Link kopieren</button>
                                <a href="{{ route('admin.invitations.show', $invitation) }}" aria-label="QR-Code für {{ $invitation->code }}">QR-Code</a>
                                <form method="post" action="{{ route('admin.invitations.destroy', $invitation) }}" data-confirm="Code {{ $invitation->code }} löschen?">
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

    <section class="card">
        <h2>Mitglieder</h2>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Name</th><th>E-Mail</th><th>Rolle</th><th class="num">Punkte</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
                <tbody>
                @foreach ($members as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->is_admin ? 'Admin' : 'Benutzer' }}</td>
                        <td class="num">{{ (int) $user->solutions_sum_points }}</td>
                        <td class="num">
                            @if ($user->solutions_exists || $user->attempts_exists || $user->hint_uses_exists)
                                <a href="{{ route('admin.users.confirm-reset', $user) }}" aria-label="Fortschritt von {{ $user->name }} zurücksetzen">Zurücksetzen</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layout>
