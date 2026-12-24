<x-layout>
    <section class="hero">
        <div>
            <h1>Lerne, dich mit Karte und Kompass zurechtzufinden</h1>
            <p>Lies Koordinaten ab, setze Punkte auf der Karte und peile Ziele an. Für jede gelöste Aufgabe bekommst du Punkte.</p>
            <p class="actions">
                <a class="button" href="{{ route('register') }}">Zugang bekommen</a>
                <a class="button secondary" href="{{ route('login') }}">Anmelden</a>
            </p>
        </div>
        <div class="hero-dial" data-dial-preview aria-hidden="true"></div>
    </section>
</x-layout>
