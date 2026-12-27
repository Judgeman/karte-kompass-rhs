<x-layout title="Folien">
    <h1>Folien</h1>
    <p class="lead">Zum Nachlesen und Wiederholen, in deinem Tempo.</p>
    @if ($decks->isEmpty())
        <p class="card">Hier gibt es noch keine Folien. Schau bald wieder vorbei.</p>
    @endif
    @foreach ($decks as $deck)
        <section class="card">
            <h2><a href="{{ route('decks.show', $deck) }}">{{ $deck->title }}</a></h2>
            @if ($deck->description)
                <p>{{ $deck->description }}</p>
            @endif
            <p class="help">{{ $deck->slides_count === 1 ? '1 Folie' : "{$deck->slides_count} Folien" }}{{ $deck->offers_pdf ? ', auch als PDF' : '' }}</p>
        </section>
    @endforeach
</x-layout>
