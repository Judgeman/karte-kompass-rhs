@props(['peaks'])
{{-- Öffnet app.js einmal nach dem Lösen. Ohne JavaScript bleibt es bei der Meldung auf der Seite. --}}
<dialog class="party" data-party aria-labelledby="party-title">
    <div class="party-rays" aria-hidden="true"></div>
    <svg class="party-hills" viewBox="0 0 100 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 24C12 10 20 12 30 18S48 4 58 12S80 2 100 16V40H0Z"/><path d="M0 34C14 22 26 26 38 28S62 16 74 24S92 18 100 26V40H0Z"/></svg>
    <div class="party-content">
        <h2 id="party-title">{{ count($peaks) > 1 ? count($peaks).' neue Abzeichen!' : 'Neues Abzeichen!' }}</h2>
        <div class="party-badges">
            @foreach ($peaks as $peak)
                <div>
                    <div class="party-medal"><x-badge :$peak /></div>
                    <h3>{{ App\Support\Badges::ALL[$peak]['title'] }}</h3>
                    <p class="where">Gipfel erreicht: {{ $peak }}, {{ App\Support\Ascent::PEAKS[$peak] }} m</p>
                    @if (count($peaks) === 1)
                        <p class="story">{{ App\Support\Badges::ALL[$peak]['story'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
        <form method="dialog" class="actions">
            <button class="button sign" autofocus>Weiter</button>
            <a href="{{ route('badges') }}">Alle Abzeichen ansehen</a>
        </form>
    </div>
</dialog>
