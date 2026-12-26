<x-layout>
    <section class="hero panorama">
        <div class="panorama-text">
            <h1>Lerne, dich mit Karte und Kompass zurechtzufinden</h1>
            <p>Lies Koordinaten ab, peile Ziele an und miss Strecken. Jeder Punkt bringt dich einen Höhenmeter weiter hinauf, von der Fulda bis auf den Alheimer und darüber hinaus.</p>
            <p class="actions">
                <a class="button sign" href="{{ route('register') }}">Zugang bekommen</a>
                <a class="button secondary" href="{{ route('login') }}">Anmelden</a>
            </p>
        </div>
        <div class="hero-dial" data-dial-preview aria-hidden="true"></div>
        <x-ascent :points="App\Support\Ascent::PEAKS['Alheimer'] - App\Support\Ascent::START" />
    </section>
</x-layout>
