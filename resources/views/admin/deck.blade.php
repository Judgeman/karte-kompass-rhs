<x-layout :title="$deck->title" :slides="true">
    <p class="back"><a href="{{ route('admin.decks.index') }}">Folien verwalten</a></p>
    <div class="title-row">
        <h1>{{ $deck->title }}</h1>
        <p class="actions centered">
            <a class="button" href="{{ route('admin.slides.create', $deck) }}">Neue Folie</a>
            <a href="{{ route('decks.show', $deck) }}">Ansehen</a>
        </p>
    </div>

    <details class="card deck-settings" @if ($errors->any()) open @endif>
        <summary>{{ $deck->is_published ? 'Veröffentlicht' : 'Entwurf, nur Admins sehen die Folien' }} · Titel und Einstellungen</summary>
        <form method="post" action="{{ route('admin.decks.update', $deck) }}">
            @csrf @method('PUT')
            <x-field name="title" label="Titel" :value="$deck->title" maxlength="255" required />
            <x-field name="description" label="Beschreibung (optional)" type="textarea" rows="2" :value="$deck->description" maxlength="2000" />
            <label class="check"><input type="checkbox" name="is_published" value="1" @checked($errors->any() ? old('is_published') : $deck->is_published)> Veröffentlicht (für alle Benutzer sichtbar)</label>
            <label class="check"><input type="checkbox" name="offers_pdf" value="1" @checked($errors->any() ? old('offers_pdf') : $deck->offers_pdf)> Benutzer können die Folien als PDF herunterladen</label>
            <button class="button">Speichern</button>
        </form>
        <div class="actions">
            <form method="post" action="{{ route('admin.decks.duplicate', $deck) }}">@csrf<button class="link action">Foliensatz duplizieren</button></form>
            <a href="{{ route('admin.decks.export', $deck) }}">Herunterladen</a>
            <form method="post" action="{{ route('admin.decks.destroy', $deck) }}" data-confirm="„{{ $deck->title }}“ mit allen Folien und Bildern löschen? Das lässt sich nicht rückgängig machen.">
                @csrf @method('DELETE')<button class="link danger">Foliensatz löschen</button>
            </form>
        </div>
    </details>

    @if ($slides->isEmpty())
        <p class="card">Noch keine Folien.</p>
    @else
        <p class="help">Klick auf eine Folie, um sie zu bearbeiten. Zum Umsortieren ziehst du sie an eine andere Stelle oder nimmst die Pfeile.</p>
        <ol class="slide-grid" data-sortable data-token="{{ csrf_token() }}">
            @foreach ($slides as $slide)
                @php $name = "Folie {$loop->iteration}"; @endphp
                <li id="folie-{{ $slide->id }}" data-move="{{ route('admin.slides.move', [$deck, $slide]) }}">
                    {{-- Der Link liegt über der Folie, weil sie selbst Links enthalten kann --}}
                    <div class="thumb-frame" draggable="true">
                        <x-slide :$slide class="thumb" inert />
                        <a href="{{ route('admin.slides.edit', [$deck, $slide]) }}" draggable="false" aria-label="{{ $slide->label() }} bearbeiten"></a>
                    </div>
                    <div class="thumb-bar">
                        <span class="thumb-number" data-number>{{ $loop->iteration }}</span>
                        <form method="post" action="{{ route('admin.slides.move', [$deck, $slide]) }}">@csrf
                            <button class="icon-button" name="position" value="{{ $loop->iteration - 1 }}" data-step="-1" title="Nach vorn" aria-label="{{ $name }} nach vorn" @disabled($loop->first)>←</button>
                            <button class="icon-button" name="position" value="{{ $loop->iteration + 1 }}" data-step="1" title="Nach hinten" aria-label="{{ $name }} nach hinten" @disabled($loop->last)>→</button>
                        </form>
                        <a class="icon-button" href="{{ route('admin.slides.create', [$deck, 'position' => $loop->iteration + 1]) }}" data-insert title="Neue Folie danach" aria-label="Neue Folie nach {{ $name }}">+</a>
                        <form method="post" action="{{ route('admin.slides.duplicate', [$deck, $slide]) }}">@csrf<button class="link action">Kopieren</button></form>
                        <form method="post" action="{{ route('admin.slides.destroy', [$deck, $slide]) }}" data-confirm="„{{ $slide->label() }}“ löschen?">@csrf @method('DELETE')<button class="link danger">Löschen</button></form>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</x-layout>
