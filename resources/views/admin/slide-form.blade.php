<x-layout :title="$slide->exists ? 'Folie bearbeiten' : 'Neue Folie'" :slides="true">
    <p class="back"><a href="{{ route('admin.decks.edit', $deck) }}{{ $slide->exists ? "#folie-{$slide->id}" : '' }}">{{ $deck->title }}</a></p>
    <div class="title-row">
        <h1>{{ $slide->exists ? "Folie {$slide->position} von {$count}" : 'Neue Folie' }}</h1>
        @if ($slide->exists)
            <p class="actions">
                @if ($previous) <a href="{{ route('admin.slides.edit', [$deck, $previous]) }}">Vorige Folie</a> @endif
                @if ($next) <a href="{{ route('admin.slides.edit', [$deck, $next]) }}">Nächste Folie</a> @endif
            </p>
        @endif
    </div>

    <form class="slide-editor" method="post" enctype="multipart/form-data" data-slide-editor data-preview-url="{{ route('admin.slides.preview', $deck) }}"
        action="{{ $slide->exists ? route('admin.slides.update', [$deck, $slide]) : route('admin.slides.store', $deck) }}">
        @csrf
        @if ($slide->exists)
            @method('PUT')
            <input type="hidden" name="slide" value="{{ $slide->id }}">
        @else
            <input type="hidden" name="position" value="{{ old('position', $slide->position) }}">
        @endif

        <div class="preview" data-preview aria-label="Vorschau" role="group"><x-slide :$slide class="thumb" /></div>

        <div class="card">
            <div class="field">
                <label for="f-layout">Art der Folie</label>
                <select id="f-layout" name="layout">
                    @foreach (App\Models\Slide::LAYOUTS as $value => $label)
                        <option value="{{ $value }}" @selected(old('layout', $slide->layout) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('layout') <p class="error">{{ $message }}</p> @enderror
            </div>
            <x-field name="title" label="Überschrift" :value="$slide->title" maxlength="255" />
            <div data-text-tools>
                <x-field name="body" label="Text" type="textarea" rows="11" :value="$slide->body" maxlength="10000"
                    help="Zeilen mit „- “ werden Stichpunkte, mit „1. “ eine Nummerierung. Vier Leerzeichen davor rücken ein, **Sternchen** heben hervor." />
            </div>
            <details class="field" @if (old('aside', $slide->aside)) open @endif>
                <summary>Zweite Textspalte</summary>
                <div data-text-tools><x-field name="aside" label="Text in der rechten Spalte" type="textarea" rows="6" :value="$slide->aside" maxlength="10000" /></div>
            </details>

            <fieldset>
                <legend>Bilder</legend>
                @foreach ($slide->images as $image)
                    <div class="image-row">
                        <img src="{{ $image->url() }}" alt="" width="{{ $image->width }}" height="{{ $image->height }}">
                        <div>
                            <x-field :name="'images.'.$image->id.'.alt'" label="Beschreibung für Menschen, die das Bild nicht sehen" :value="$image->alt" maxlength="255" />
                            <label class="check"><input type="checkbox" name="images[{{ $image->id }}][remove]" value="1" @checked(old("images.{$image->id}.remove"))> Beim Speichern entfernen</label>
                        </div>
                    </div>
                @endforeach
                <div class="field">
                    <label for="uploads">Bilder hinzufügen</label>
                    <input id="uploads" name="uploads[]" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-shrink aria-describedby="uploads-help">
                    @if ($errors->has('uploads') || $errors->has('uploads.*'))
                        <p class="error">{{ $errors->first('uploads') ?: $errors->first('uploads.*') }}</p>
                    @endif
                    <p class="help" id="uploads-help">JPG, PNG, WebP oder GIF. Große Fotos verkleinert dein Browser vorher. Neue Bilder erscheinen nach dem Speichern in der Folie.</p>
                </div>
            </fieldset>

            <p class="actions centered">
                <button class="button">Speichern</button>
                @if ($next)
                    <button class="button secondary" name="next" value="1">Speichern und zur nächsten</button>
                @endif
            </p>
        </div>
    </form>
</x-layout>
