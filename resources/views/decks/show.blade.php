<x-layout :title="$deck->title" :slides="true">
    <p class="back"><a href="{{ route('decks.index') }}">Folien</a></p>
    <div class="title-row">
        <h1 class="deck-title">{{ $deck->title }}</h1>
        @if (auth()->user()->is_admin)
            <p><a href="{{ route('admin.decks.edit', $deck) }}">Bearbeiten</a></p>
        @endif
    </div>
    @unless ($deck->is_published)
        <p class="notice">Entwurf: Diese Folien sehen nur Admins.</p>
    @endunless

    @if ($slides->isEmpty())
        <p class="card">Dieser Foliensatz ist noch leer.</p>
    @else
        <section class="deck" data-deck aria-label="Folien" tabindex="-1"
            @if ($deck->offersPdfTo(auth()->user()))
            data-pdf-name="{{ Str::slug($deck->title, language: 'de') ?: 'folien' }}.pdf"
            data-pdf-title="{{ $deck->title }}"
            data-pdf-script="{{ asset('js/slides-pdf.js') }}?v={{ filemtime(public_path('js/slides-pdf.js')) }}"
            data-pdf-library="{{ asset('vendor/jspdf/jspdf.umd.min.js') }}"
            data-pdf-fonts="{{ asset('fonts/pdf') }}"
            data-pdf-contours="{{ asset('img/hoehenlinien.svg') }}"
            @endif
        >
            <div class="deck-stage">
                @foreach ($slides as $slide)
                    <x-slide :$slide id="folie-{{ $loop->iteration }}" role="group" aria-label="Folie {{ $loop->iteration }} von {{ $loop->count }}" />
                @endforeach
            </div>
            <div class="deck-bar" data-deck-bar hidden>
                <button type="button" class="button secondary" data-deck-previous>Zurück</button>
                <label class="deck-jump"><span class="sr-only">Zu Folie springen</span>
                    <select data-deck-select>
                        @foreach ($slides as $slide)
                            <option value="{{ $loop->iteration }}">{{ $loop->iteration }}/{{ $loop->count }} {{ $slide->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="button" class="button secondary" data-deck-fullscreen hidden>Vollbild</button>
                <button type="button" class="button" data-deck-next>Weiter</button>
            </div>
        </section>
        <p class="help" data-deck-help hidden>Blättern geht auch mit den Pfeiltasten oder durch Wischen.</p>
        @if ($deck->offersPdfTo(auth()->user()))
            <div class="deck-download" data-pdf hidden>
                <button type="button" class="button secondary" data-pdf-button>Als PDF herunterladen</button>
                <p class="help" data-pdf-status role="status">{{ $deck->offers_pdf ? 'Alle Folien in einer Datei, zum Mitnehmen oder Drucken.' : 'Diesen Knopf sehen nur Admins, für Benutzer ist der Download ausgeschaltet.' }}</p>
            </div>
        @endif
    @endif
</x-layout>
