<x-layout title="QR-Code">
    <p class="back"><a href="{{ route('admin.users.index') }}">Benutzer</a></p>
    <section class="card medium invitation">
        <h1>Registrieren mit QR-Code</h1>
        @if ($invitation->note)
            <p>{{ $invitation->note }}</p>
        @endif
        <div class="qr-code" role="img" aria-label="QR-Code mit dem Link zur Registrierung">{{ $qrCode }}</div>
        <p>Scan den Code mit der Kamera deines Handys. Der Einmal-Code ist dann schon eingetragen.</p>
        <p class="reading">Einmal-Code: <code>{{ $invitation->code }}</code></p>
        <p class="actions centered">
            <button type="button" class="button secondary" data-copy="{{ $link }}">Link kopieren</button>
        </p>
        <p class="help">Der Code gilt für genau ein Konto. Für jede weitere Person brauchst du einen eigenen.</p>
    </section>
</x-layout>
