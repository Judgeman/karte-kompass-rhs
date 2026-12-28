<x-layout title="Freie Karte" :map="true">
    <h1>Freie Karte</h1>
    <p class="lead">Such dir eigene Ziele und übe, so oft du willst. Punkte kannst du hier weder gewinnen noch verlieren.</p>

    <section class="card practice" data-practice>
        <div class="toolbar">
            <div role="group" aria-label="Maßstab wählen">
                @foreach ([25000, 50000] as $scale)
                    <button type="button" class="toggle" data-scale="{{ $scale }}" aria-pressed="false">1:{{ number_format($scale, 0, ',', '.') }}</button>
                @endforeach
            </div>
            <div role="group" aria-label="Werkzeuge einblenden">
                <button type="button" class="toggle" data-tool="ruler" aria-pressed="false">Lineal</button>
                <button type="button" class="toggle" data-tool="compass" aria-pressed="false">Kompass</button>
                <button type="button" class="toggle" data-tool="flag" aria-pressed="false">Fähnchen</button>
                <button type="button" class="toggle" data-locate aria-pressed="false">Mein Standort</button>
            </div>
        </div>

        <div class="map-frame">
            <div class="map" data-practice-map="{{ json_encode(config('map.start')) }}" role="application" aria-label="Freie Karte"></div>
            <span class="map-scale grid-info">Maßstab <output data-scale-reading></output></span>
        </div>

        <div class="readings">
            <div data-for="position" hidden>
                <p class="reading" data-position-status role="status"></p>
                <div data-position-centre hidden>
                    <p><button type="button" class="toggle" data-follow aria-pressed="false">Karte folgt mir</button></p>
                    <p class="help">Lies deine Koordinate zuerst selbst am Gitter ab.
                        <button type="button" class="link action" data-position-centre-button>Karte auf mich zentrieren</button></p>
                </div>
            </div>
            <div data-for="ruler" hidden>
                <p class="reading">Lineal: <output data-ruler-reading></output></p>
                <p class="help">Zieh die Enden an ihren Platz oder tippe auf die Karte. Die Zentimeter gelten für den angezeigten Maßstab.
                    <button type="button" class="link action" data-reset="ruler">Lineal in den Ausschnitt holen</button></p>
            </div>
            <div data-for="compass" hidden>
                <p class="reading">Kompass</p>
                <p class="help">Zieh die rote Mitte auf deinen Standort, dreh den Pfeil auf das Ziel und lies die Zahl am Ring ab.
                    <button type="button" class="link action" data-reset="compass">Kompass in die Mitte holen</button></p>
            </div>
            <div data-for="flag" hidden>
                <p class="reading">Fähnchen</p>
                <p class="help">Zieh es auf die Stelle, die du dir merken willst. Es bleibt auf diesem Gerät gespeichert, bis du es ausschaltest.
                    <button type="button" class="link action" data-flag-find>Zum Fähnchen</button> oder
                    <button type="button" class="link action" data-reset="flag">Fähnchen in die Mitte holen</button></p>
            </div>
        </div>

        <details class="check-result" data-check hidden>
            <summary><span class="when-closed">Details einblenden</span><span class="when-open">Details ausblenden</span></summary>
            <dl class="instructions">
                <div data-for="position" hidden><dt>Dein Standort</dt><dd data-own-position></dd></div>
                <div data-for="ruler" hidden><dt>Luftlinie in der Natur</dt><dd data-ruler-distance></dd></div>
                <div data-for="compass" hidden><dt>Marschrichtung, bezogen auf geografisch Nord</dt><dd data-compass-angle></dd></div>
                <div data-for="compass" hidden><dt>Standort des Kompasses</dt><dd data-compass-position></dd></div>
                <div data-for="flag" hidden><dt>Koordinate des Fähnchens</dt><dd data-flag-position></dd></div>
            </dl>
        </details>
    </section>
    <p class="help">Bildschirme sind unterschiedlich groß. Miss deshalb mit dem eingeblendeten Lineal und nicht mit einem echten.</p>
</x-layout>
