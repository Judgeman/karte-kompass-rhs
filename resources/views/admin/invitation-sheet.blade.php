<x-layout title="Codes drucken">
    <div class="no-print">
        <p class="back"><a href="{{ route('admin.users.index') }}">Benutzer</a></p>
        <h1>Codes drucken</h1>
        @if ($invitations->isEmpty())
            <p class="card">Es gibt keine offenen Codes. Erstell zuerst welche unter „Benutzer“.</p>
        @else
            <section class="card">
                @if ($notes->count() > 1)
                    <form class="sheet-filter" method="get">
                        <div class="field">
                            <label for="note">Welche Codes?</label>
                            <select id="note" name="notiz">
                                <option value="">Alle offenen Codes</option>
                                @foreach ($notes as $option)
                                    <option value="{{ $option }}" @selected($option === $note)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="button secondary">Anzeigen</button>
                    </form>
                @endif
                <p>{{ $invitations->count() === 1 ? '1 Kärtchen' : "{$invitations->count()} Kärtchen" }} auf {{ $pages = (int) ceil($invitations->count() / $perPage) }} {{ $pages === 1 ? 'Seite' : 'Seiten' }} A4. Schneide sie an den gestrichelten Linien aus.</p>
                <button type="button" class="button" data-print>Drucken</button>
                <p class="help">Jeder Code gilt für genau ein Konto. Wer ein Kärtchen hat, kann sich ohne Freigabe registrieren, gib sie also nur an die richtigen Personen.</p>
            </section>
        @endif
    </div>
    @foreach ($invitations->chunk($perPage) as $page)
        <div class="sheet">
            @foreach ($page as $invitation)
                <article class="code-card">
                    <div class="qr-code" role="img" aria-label="QR-Code mit dem Link zur Registrierung">{{ App\Support\QrCode::svg($invitation->link()) }}</div>
                    <div>
                        <h2>{{ config('app.name') }}</h2>
                        <p>Scan den Code mit deinem Handy und leg dein Konto an.</p>
                        <p>Oder im Browser: <span class="address">{{ $address }}</span></p>
                        <p>Einmal-Code:<br><code>{{ $invitation->code }}</code></p>
                        @if ($invitation->note)
                            <p class="note">{{ $invitation->note }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endforeach
</x-layout>
