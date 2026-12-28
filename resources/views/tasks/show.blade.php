@php
    use App\Enums\TaskType;
    $type = $task->type;
    $result = session('result');
    $points = auth()->user()->totalPoints();
    $gained = $result['gained'] ?? 0;
    $ascent = new App\Support\Ascent($points);
    $newPeaks = array_keys($ascent->newPeaksSince($points - $gained));
    $newPeak = end($newPeaks) ?: null;
    $station = $stations->search(fn ($station) => $station->is($task));
    $pointsText = match (true) {
        $solution !== null => "gelöst mit {$solution->points} von {$task->points} Punkten",
        $available < $task->points => "noch {$available} von {$task->points} Punkten möglich",
        $task->penalty > 0 => "{$task->points} Punkte, jeder Fehlversuch kostet {$task->penalty}",
        default => "{$task->points} Punkte",
    };
@endphp
<x-layout :title="$task->title" :map="$task->showsMap()">
    <p class="back">
        @if ($location)
            <a href="{{ route('categories.index', ['ort' => $location]) }}">Aufgaben in {{ $location }}</a>
        @else
            <a href="{{ route('categories.show', $task->category) }}">{{ $task->category->name }}</a>
        @endif
    </p>
    @unless ($task->is_published)
        <p class="notice">Entwurf: Diese Aufgabe sehen nur Admins.</p>
    @endunless

    @if ($station !== false && $stations->count() > 1)
        <div class="stations">
            <span>Station {{ $station + 1 }} von {{ $stations->count() }}</span>
            <span class="dots" aria-hidden="true">
                @foreach ($stations as $dot)<i @class(['solved' => $dot->solved, 'here' => $loop->index === $station])></i>@endforeach
            </span>
        </div>
    @endif
    <h1>{{ $task->title }}</h1>
    <p class="help">{{ $type->label() }}, {{ $pointsText }}</p>
    <p class="task-text">{!! nl2br(e($task->description)) !!}</p>

    @if ($gained > 0)
        <section class="success" role="status" data-celebrate="{{ $newPeak ? 'peak' : 'solved' }}">
            <p class="gain" aria-hidden="true">+<span data-count-from="0">{{ $gained }}</span></p>
            <div>
                <h2>Richtig!</h2>
                <p>{{ $result['message'] }} Du stehst jetzt auf {{ $ascent->height() }} m Höhe.</p>
                @if (! $newPeak && $ascent->next())
                    <p>Nächster Gipfel: {{ $ascent->next() }}, noch {{ $ascent->metresToNext() }} Höhenmeter.</p>
                @endif
                @if ($newPeaks)
                    <p>{{ count($newPeaks) > 1 ? 'Neue Abzeichen' : 'Neues Abzeichen' }}: <a href="{{ route('badges') }}">{{ implode(', ', array_map(fn (string $peak) => App\Support\Badges::ALL[$peak]['title'], $newPeaks)) }}</a></p>
                @endif
            </div>
            @if ($newPeak)
                <p class="stamp"><span>Gipfel erreicht</span><strong>{{ $newPeak }}</strong><span>{{ App\Support\Ascent::PEAKS[$newPeak] }} m</span></p>
            @endif
        </section>
        @if ($newPeaks)
            <x-badge-party :peaks="$newPeaks" />
        @endif
    @elseif ($result)
        <div @class(['notice', 'good' => $result['correct'], 'bad' => ! $result['correct']]) role="status">
            <strong>{{ $result['correct'] ? 'Richtig!' : 'Noch nicht richtig.' }}</strong> {{ $result['message'] }}
        </div>
    @endif

    @if ($solution && $task->explanation)
        <section class="card explanation">
            <h2>Erklärung</h2>
            <p>{!! nl2br(e($task->explanation)) !!}</p>
        </section>
    @endif

    @if ($solution)
        <p class="actions">
            @if ($next)
                <a class="button sign" href="{{ route('tasks.show', ['task' => $next, 'ort' => $location]) }}">Nächste Aufgabe</a>
            @else
                <a class="button" href="{{ route('categories.index', ['ort' => $location]) }}">Zur Übersicht</a>
            @endif
        </p>
    @endif

    <form method="post" action="{{ route('tasks.answer', ['task' => $task, 'ort' => $location]) }}" @class(['card', 'answer', 'with-map' => $task->showsMap()]) @if ($type === TaskType::Field) data-field-task @endif>
        @csrf
        @if ($task->showsMap())
            <div class="map" data-task-map="{{ $type->value }}" data-map="{{ json_encode($task->mapData()) }}"
                @if ($type === TaskType::Field) data-flag-key="faehnchen-{{ auth()->id() }}-{{ $task->id }}" @endif
                role="application" aria-label="Karte zur Aufgabe"></div>
        @endif

        <div class="answer-fields">
            @if ($type === TaskType::Choice)
                <fieldset>
                    <legend>Deine Antwort</legend>
                    @foreach ($task->config['options'] as $index => $option)
                        <label class="check option">
                            <input type="radio" name="option" value="{{ $index }}" @checked((string) old('option') === (string) $index) required>
                            {{ $option }}
                        </label>
                    @endforeach
                </fieldset>
                @error('option') <p class="error">{{ $message }}</p> @enderror
            @elseif ($type === TaskType::Number)
                @if ($task->showsMap())
                    <p>Zieh die beiden Enden des Lineals auf A und B. Du kannst auch auf die Karte tippen, dann springt das nähere Ende dorthin.</p>
                    <p class="reading">Lineal: <output data-ruler-reading></output></p>
                    <p class="help">Das Lineal rechnet mit dem Maßstab 1:{{ number_format($task->config['scale'], 0, ',', '.') }}, egal wie weit du hineinzoomst.
                        <button type="button" class="link action" data-ruler-reset>Lineal in den Ausschnitt holen</button></p>
                @endif
                <x-field name="value" type="number" step="any" required
                    :label="'Deine Antwort'.(($task->config['unit'] ?? null) ? ' in '.$task->config['unit'] : '')" />
            @elseif ($type === TaskType::Coordinates && $task->grid() === 'utmref')
                <x-field name="utmref" label="UTMREF-Koordinate" placeholder="32U ME 1234 5678" maxlength="50" autocomplete="off" required
                    help="Zonenfeld, Planquadrat, dann Ost- und Nordwert mit gleich vielen Ziffern. Das Zonenfeld darfst du weglassen." />
            @elseif ($type === TaskType::Coordinates)
                <x-field name="lat" label="Breite (N/S)" placeholder="N 51° 18,765'" maxlength="50" autocomplete="off" required />
                <x-field name="lng" label="Länge (E/O/W)" placeholder="E 9° 28,782'" maxlength="50" autocomplete="off" required />
                <p class="help">Auch möglich: Dezimalgrad (51,31275) oder Grad, Minuten, Sekunden (51° 18' 45,9").</p>
            @elseif ($type === TaskType::MapPoint)
                <input type="hidden" name="lat" value="{{ old('lat') }}">
                <input type="hidden" name="lng" value="{{ old('lng') }}">
                <p>Klicke auf die Karte, um deinen Punkt zu setzen. Du kannst ihn danach verschieben.</p>
                @if ($errors->hasAny('lat', 'lng'))
                    <p class="error">{{ $errors->first() }}</p>
                @endif
            @elseif ($type === TaskType::Bearing)
                <p>Der Kompass liegt an deinem Standort. Drehe den Pfeil auf das Ziel und lies die Zahl am Ring ab.</p>
                <x-field name="value" type="number" step="any" min="0" max="360" label="Marschrichtungszahl in Grad"
                    help="Bezogen auf geografisch Nord, also den oberen Kartenrand" required />
            @elseif ($type === TaskType::Field)
                <dl class="instructions">
                    @foreach ($task->fieldInstructions() as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($task->showsMap())
                    <div class="flag-tools" data-flag-tools>
                        <p class="help" data-flag-set="no">Merk dir die Zielstelle mit einem Fähnchen: Tipp auf die Karte oder
                            <button type="button" class="link action" data-flag-place>setz es in die Mitte</button>.</p>
                        <div data-flag-set="yes" hidden>
                            <p class="help">Dein Fähnchen bleibt auf diesem Gerät gespeichert. Zum Verschieben ziehst du es. Ob es richtig steht, erfährst du erst am Ziel.</p>
                            <p class="actions"><button type="button" class="toggle" data-flag-find>Zum Fähnchen</button>
                                <button type="button" class="link danger" data-flag-remove>Entfernen</button></p>
                        </div>
                    </div>
                @endif
                @if ($task->startsFromPoint())
                    <p class="help">Die Marschrichtung bezieht sich auf geografisch Nord. Dein Kompass zeigt nach magnetisch Nord, denk an die Missweisung.</p>
                    @if ($hintUsed || $solution)
                        <p class="notice"><strong>Lösungshilfe:</strong> {{ $task->hint() }}</p>
                    @endif
                @endif
                <p>Geh mit dem Smartphone zum Ziel und tippe erst dort auf den Knopf. Als richtig gilt ein Umkreis von {{ $task->config['tolerance'] }} m.</p>
                <input type="hidden" name="lat">
                <input type="hidden" name="lng">
                <input type="hidden" name="accuracy">
                <p class="error" data-field-status role="status" hidden></p>
                @if ($errors->any())
                    <p class="error" data-field-error>{{ $errors->first() }}</p>
                @endif
            @endif
            <button class="button">{{ $type === TaskType::Field ? 'Ich bin am Ziel' : 'Antwort prüfen' }}</button>
            @if ($type === TaskType::Field)
                <p><strong>Bleib nach dem Antippen stehen und warte</strong>, bis das Ergebnis erscheint. Die Standortabfrage kann bis zu 20 Sekunden dauern.</p>
                <p class="help">Dein Standort wird nur beim Antippen abgefragt und nicht gespeichert, nur der Abstand zum Ziel.</p>
            @endif
        </div>
    </form>

    @if ($task->hint() !== null && ! $hintUsed && ! $solution)
        @php $hintPrice = min($task->hint_cost, $available); @endphp
        <form class="card" method="post" action="{{ route('tasks.hint', ['task' => $task, 'ort' => $location]) }}" data-fresh-token
            @if ($hintPrice > 0) data-confirm="Lösungshilfe für {{ $hintPrice }} Punkte zeigen? Möglich sind danach noch {{ $available - $hintPrice }} Punkte." @endif>
            @csrf
            <h2>Kommst du nicht weiter?</h2>
            <p>Die Lösungshilfe rechnet dir die Missweisung in die Zahl für deinen Kompass um.</p>
            <button class="button secondary">Lösungshilfe zeigen ({{ $hintPrice > 0 ? "kostet $hintPrice Punkte" : 'kostenlos' }})</button>
        </form>
    @endif
</x-layout>
