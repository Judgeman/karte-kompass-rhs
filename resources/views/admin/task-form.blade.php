@php
    $config = $task->config ?? [];
    $currentType = old('type', $task->type->value);
@endphp
<x-layout :title="$task->exists ? 'Aufgabe bearbeiten' : 'Neue Aufgabe'" map>
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <form class="card" method="post" data-task-form
        action="{{ $task->exists ? route('admin.tasks.update', $task) : route('admin.tasks.store') }}">
        @csrf
        @if ($task->exists) @method('PUT') @endif
        <div class="title-row">
            <h1>{{ $task->exists ? 'Aufgabe bearbeiten' : 'Neue Aufgabe' }}</h1>
            @if ($task->exists) <a href="{{ route('tasks.show', $task) }}">Aufgabe ansehen</a> @endif
        </div>

        <x-field name="title" label="Titel" :value="$task->title" maxlength="255" required />
        <x-field name="location" label="Ort (optional)" :value="$task->location" maxlength="100" list="locations" autocomplete="off"
            help="Danach können Benutzer filtern. Lass das Feld leer, wenn der Ort die Lösung verraten würde." />
        <datalist id="locations">
            @foreach ($locations as $location)
                <option value="{{ $location }}"></option>
            @endforeach
        </datalist>
        <x-field name="description" label="Aufgabenstellung" type="textarea" :value="$task->description" required />
        <x-field name="explanation" label="Erklärung (optional)" type="textarea" rows="3" :value="$task->explanation" help="Wird gezeigt, sobald die Aufgabe gelöst ist" />

        <div class="columns">
            <div class="field">
                <label for="category_id">Kategorie</label>
                <select id="category_id" name="category_id" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $task->category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="error">{{ $message }}</p> @enderror
            </div>
            <x-field name="points" label="Punkte" type="number" min="1" max="1000" :value="$task->points" required />
            <x-field name="penalty" label="Abzug je Fehlversuch" type="number" min="0" max="1000" :value="$task->penalty" required />
            <x-field name="position" label="Reihenfolge" type="number" min="0" max="10000" :value="$task->position" required />
        </div>

        <div class="field">
            <label for="type">Aufgabentyp</label>
            <select id="type" name="type" required>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" data-hint="{{ $type->hint() }}" @selected($currentType === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <p class="help" data-type-hint></p>
            @error('type') <p class="error">{{ $message }}</p> @enderror
        </div>

        @if ($errors->has('config') || $errors->has('config.*'))
            <p class="notice bad" role="alert">Bei der Lösung stimmt noch etwas nicht: {{ $errors->first('config') ?: $errors->first('config.*') }}</p>
        @endif

        <fieldset class="solution" data-types="choice" @disabled($currentType !== 'choice') @if ($currentType !== 'choice') hidden @endif>
            <legend>Antworten</legend>
            <p class="help">Markiere links die richtige Antwort. Leere Felder werden ignoriert.</p>
            @for ($i = 0; $i < 6; $i++)
                <div class="option-row">
                    <input type="radio" name="config[correct]" value="{{ $i }}" aria-label="Antwort {{ $i + 1 }} ist richtig"
                        @checked((int) old('config.correct', $config['correct'] ?? 0) === $i)>
                    <input type="text" name="config[options][{{ $i }}]" value="{{ old("config.options.$i", $config['options'][$i] ?? '') }}"
                        aria-label="Antwort {{ $i + 1 }}" placeholder="Antwort {{ $i + 1 }}" maxlength="500">
                </div>
            @endfor
        </fieldset>

        <fieldset class="solution" data-types="number" @disabled($currentType !== 'number') @if ($currentType !== 'number') hidden @endif>
            <legend>Lösung</legend>
            <div class="columns">
                <x-field name="config.value" label="Richtige Zahl" type="number" step="any" :value="$config['value'] ?? null" required />
                <x-field name="config.tolerance" id="tolerance-number" label="Erlaubte Abweichung" type="number" step="any" min="0" :value="$config['tolerance'] ?? 0" required />
                <x-field name="config.unit" label="Einheit (optional)" maxlength="20" placeholder="m" :value="$config['unit'] ?? null" />
            </div>
            @php $showRuler = old('_token') ? old('config.show_map') : ($config['show_map'] ?? false); @endphp
            <label class="check"><input type="checkbox" name="config[show_map]" value="1" data-toggles="ruler-fields" @checked($showRuler)> Karte mit Lineal zeigen, um eine Strecke zu messen</label>
            <fieldset id="ruler-fields" @disabled(! $showRuler) @if (! $showRuler) hidden @endif>
                <p class="help">Setze A und B per Klick auf die Karte, danach kannst du sie verschieben. Die Benutzer messen dazwischen mit einem Lineal, das Zentimeter im gewählten Maßstab anzeigt.</p>
                <div class="columns">
                    <div class="field">
                        <label for="ruler-scale">Maßstab</label>
                        <select id="ruler-scale" name="config[scale]" required>
                            @foreach (\App\Http\Requests\TaskRequest::MAP_SCALES as $scale)
                                <option value="{{ $scale }}" @selected((int) old('config.scale', $config['scale'] ?? 25000) === $scale)>1:{{ number_format($scale, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="grid-ruler">Kartengitter</label>
                        <select id="grid-ruler" name="config[grid]" required>
                            @foreach (['utmref' => 'UTMREF', 'geo' => 'Grad und Minuten'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('config.grid', $config['grid'] ?? 'utmref') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="map" data-admin-map="ruler"></div>
                <p class="help" data-distance>Setze A und B, dann steht hier die Entfernung.</p>
                <div class="columns">
                    <div class="field">
                        <label for="utmref-ruler-from">A UTMREF</label>
                        <input id="utmref-ruler-from" data-utmref="from_lat from_lng" placeholder="32U ME 12345 67890" autocomplete="off">
                    </div>
                    <x-field name="config.from_lat" id="ruler-from-lat" label="A Breite" type="number" step="any" min="-85" max="85" :value="$config['from_lat'] ?? null" required />
                    <x-field name="config.from_lng" id="ruler-from-lng" label="A Länge" type="number" step="any" min="-180" max="180" :value="$config['from_lng'] ?? null" required />
                </div>
                <div class="columns">
                    <div class="field">
                        <label for="utmref-ruler-to">B UTMREF</label>
                        <input id="utmref-ruler-to" data-utmref="to_lat to_lng" placeholder="32U ME 12345 67890" autocomplete="off">
                    </div>
                    <x-field name="config.to_lat" id="ruler-to-lat" label="B Breite" type="number" step="any" min="-85" max="85" :value="$config['to_lat'] ?? null" required />
                    <x-field name="config.to_lng" id="ruler-to-lng" label="B Länge" type="number" step="any" min="-180" max="180" :value="$config['to_lng'] ?? null" required />
                </div>
            </fieldset>
        </fieldset>

        @php $isPoint = in_array($currentType, ['coordinates', 'map_point'], true); @endphp
        <fieldset class="solution" data-types="coordinates map_point" @disabled(! $isPoint) @if (! $isPoint) hidden @endif>
            <legend>Gesuchter Punkt</legend>
            <p class="help">Klicke auf die Karte oder tippe die Koordinate ein, um den Punkt zu setzen. Der Ausschnitt, den du hier einstellst, ist auch der Startausschnitt für die Benutzer.
                Beim Typ „Punkt auf der Karte setzen“ sollte der Punkt deshalb nicht genau in der Mitte liegen.</p>
            <div class="field">
                <label for="grid-point">Koordinatengitter</label>
                <select id="grid-point" name="config[grid]" required>
                    @foreach (['utmref' => 'UTMREF', 'geo' => 'Grad und Minuten'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('config.grid', $task->exists && $task->type->usesMap() ? $task->grid() : 'utmref') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="map" data-admin-map="point"></div>
            <div class="columns">
                <div class="field">
                    <label for="utmref-point">UTMREF</label>
                    <input id="utmref-point" data-utmref="lat lng" placeholder="32U ME 12345 67890" autocomplete="off">
                </div>
                <x-field name="config.lat" label="Breite" type="number" step="any" min="-85" max="85" :value="$config['lat'] ?? null" required />
                <x-field name="config.lng" label="Länge" type="number" step="any" min="-180" max="180" :value="$config['lng'] ?? null" required />
                <x-field name="config.tolerance" id="tolerance-point" label="Erlaubte Abweichung in Metern" type="number" min="1" max="1000000" :value="$config['tolerance'] ?? 100" required />
            </div>
            @foreach (['view_lat' => 51.2, 'view_lng' => 10.3, 'view_zoom' => 6] as $key => $default)
                <input type="hidden" name="config[{{ $key }}]" value="{{ old("config.$key", $config[$key] ?? $default) }}">
            @endforeach
        </fieldset>

        <fieldset class="solution" data-types="bearing" @disabled($currentType !== 'bearing') @if ($currentType !== 'bearing') hidden @endif>
            <legend>Standort und Ziel</legend>
            <p class="help">Der erste Klick setzt den Standort, der zweite das Ziel. Danach kannst du beide verschieben. Die richtige Gradzahl wird daraus berechnet.</p>
            <div class="field">
                <label for="grid-bearing">Koordinatengitter</label>
                <select id="grid-bearing" name="config[grid]" required>
                    @foreach (['utmref' => 'UTMREF', 'geo' => 'Grad und Minuten'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('config.grid', $task->exists && $task->type->usesMap() ? $task->grid() : 'utmref') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="map" data-admin-map="bearing"></div>
            <div class="columns">
                <div class="field">
                    <label for="utmref-from">Standort UTMREF</label>
                    <input id="utmref-from" data-utmref="from_lat from_lng" placeholder="32U ME 12345 67890" autocomplete="off">
                </div>
                <div class="field">
                    <label for="utmref-to">Ziel UTMREF</label>
                    <input id="utmref-to" data-utmref="to_lat to_lng" placeholder="32U ME 12345 67890" autocomplete="off">
                </div>
                <x-field name="config.from_lat" label="Standort Breite" type="number" step="any" min="-85" max="85" :value="$config['from_lat'] ?? null" required />
                <x-field name="config.from_lng" label="Standort Länge" type="number" step="any" min="-180" max="180" :value="$config['from_lng'] ?? null" required />
                <x-field name="config.to_lat" label="Ziel Breite" type="number" step="any" min="-85" max="85" :value="$config['to_lat'] ?? null" required />
                <x-field name="config.to_lng" label="Ziel Länge" type="number" step="any" min="-180" max="180" :value="$config['to_lng'] ?? null" required />
                <x-field name="config.tolerance" id="tolerance-bearing" label="Erlaubte Abweichung in Grad" type="number" step="any" min="1" max="45" :value="$config['tolerance'] ?? 5" required />
            </div>
        </fieldset>

        @php
            $fieldMode = old('config.mode', $config['mode'] ?? 'coordinate');
            $showMap = old('_token') ? old('config.show_map') : ($config['show_map'] ?? true);
        @endphp
        <fieldset class="solution" data-types="field" @disabled($currentType !== 'field') @if ($currentType !== 'field') hidden @endif>
            <legend>Ziel im Gelände</legend>
            <div class="columns">
                <div class="field">
                    <label for="field-mode">Was bekommen die Benutzer?</label>
                    <select id="field-mode" name="config[mode]" required>
                        <option value="coordinate" @selected($fieldMode === 'coordinate')>Zielkoordinate</option>
                        <option value="bearing" @selected($fieldMode === 'bearing')>Ausgangspunkt, Marschrichtung und Entfernung</option>
                    </select>
                </div>
                <div class="field">
                    <label for="grid-field">Koordinaten und Gitter</label>
                    <select id="grid-field" name="config[grid]" required>
                        @foreach (['utmref' => 'UTMREF', 'geo' => 'Grad und Minuten'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('config.grid', $task->exists && $task->type->usesMap() ? $task->grid() : 'utmref') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p class="help">Klicke auf die Karte, um die Punkte zu setzen, danach kannst du sie verschieben. Marschrichtung und Entfernung werden berechnet.
                Das Ziel wird den Benutzern nie auf der Karte gezeigt. Achte darauf, dass es öffentlich zugänglich und sicher erreichbar ist.</p>
            <div class="map" data-admin-map="field"></div>
            <fieldset class="columns" data-mode="bearing">
                <div class="field">
                    <label for="utmref-start">Ausgangspunkt UTMREF</label>
                    <input id="utmref-start" data-utmref="from_lat from_lng" placeholder="32U ME 12345 67890" autocomplete="off">
                </div>
                <x-field name="config.from_lat" id="field-from-lat" label="Ausgangspunkt Breite" type="number" step="any" min="-85" max="85" :value="$config['from_lat'] ?? null" required />
                <x-field name="config.from_lng" id="field-from-lng" label="Ausgangspunkt Länge" type="number" step="any" min="-180" max="180" :value="$config['from_lng'] ?? null" required />
            </fieldset>
            <div class="columns">
                <div class="field">
                    <label for="utmref-target">Ziel UTMREF</label>
                    <input id="utmref-target" data-utmref="lat lng" placeholder="32U ME 12345 67890" autocomplete="off">
                </div>
                <x-field name="config.lat" id="field-lat" label="Ziel Breite" type="number" step="any" min="-85" max="85" :value="$config['lat'] ?? null" required />
                <x-field name="config.lng" id="field-lng" label="Ziel Länge" type="number" step="any" min="-180" max="180" :value="$config['lng'] ?? null" required />
            </div>
            <x-field name="config.tolerance" id="tolerance-field" label="Erlaubte Abweichung in Metern" type="number" min="10" max="1000" :value="$config['tolerance'] ?? 30" required
                help="Smartphones messen im Freien auf etwa 5 bis 10 m genau, im Wald schlechter. Empfohlen sind mindestens 25 m, bei Marschrichtungen zusätzlich etwa ein Zehntel der Strecke." />
            <fieldset data-mode="bearing">
                <legend>Lösungshilfe für die Missweisung</legend>
                <p class="help">Die Marschrichtung gilt für geografisch Nord, das Umrechnen für den Kompass ist Teil der Übung. Wer nicht weiterkommt, kann sich die fertige Kompasszahl zeigen lassen.
                    Um Rotenburg beträgt die Missweisung Anfang 2027 rund 4,1°, etwa 0,1° mehr pro Jahr.</p>
                <div class="columns">
                    <x-field name="config.declination" label="Missweisung in Grad" type="number" step="0.1" min="-30" max="30" :value="$config['declination'] ?? \App\Models\Task::DEFAULT_DECLINATION" required
                        help="Ost positiv, West negativ" />
                    <x-field name="hint_cost" label="Preis in Punkten" type="number" min="0" max="1000" :value="$task->hint_cost ?? 3" required help="0 = kostenlos" />
                </div>
            </fieldset>
            @foreach (['view_lat' => 51.2, 'view_lng' => 10.3, 'view_zoom' => 6] as $key => $default)
                <input type="hidden" name="config[{{ $key }}]" value="{{ old("config.$key", $config[$key] ?? $default) }}">
            @endforeach
            <label class="check"><input type="checkbox" name="config[show_map]" value="1" @checked($showMap)> Karte in der Aufgabe zeigen (dein Ausschnitt von oben). Ohne Haken brauchen die Benutzer eine eigene Karte.</label>
        </fieldset>

        <p class="help">Änderst du den Typ oder die Lösung einer bestehenden Aufgabe, zählen frühere Fehlversuche und genutzte Lösungshilfen nicht mehr.</p>
        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('_token') ? old('is_published') : $task->is_published)> Veröffentlicht (für alle Benutzer sichtbar)</label>
        <button class="button">Speichern</button>
    </form>
    @if ($task->exists)
        <form method="post" action="{{ route('admin.tasks.destroy', $task) }}"
            data-confirm="Aufgabe wirklich löschen? Wer sie gelöst hat, verliert die Punkte dafür. Zum Ausblenden reicht es, „Veröffentlicht“ abzuwählen.">
            @csrf @method('DELETE')
            <button class="link danger">Aufgabe löschen</button>
        </form>
    @endif
</x-layout>
