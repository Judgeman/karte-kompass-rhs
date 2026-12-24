@php
    use App\Enums\TaskType;
    $type = $task->type;
    $result = session('result');
@endphp
<x-layout :title="$task->title" :map="$type->usesMap()">
    <p class="back"><a href="{{ route('categories.show', $task->category) }}">{{ $task->category->name }}</a></p>
    @unless ($task->is_published)
        <p class="notice">Entwurf: Diese Aufgabe sehen nur Admins.</p>
    @endunless

    <h1>{{ $task->title }}</h1>
    <p class="help">{{ $type->label() }}, {{ $task->points }} Punkte @if ($solution) (schon gelöst) @endif</p>
    <p class="task-text">{!! nl2br(e($task->description)) !!}</p>

    @if ($result)
        <div @class(['notice', 'good' => $result['correct'], 'bad' => ! $result['correct']]) role="status">
            @if ($result['correct'])
                <strong>Richtig!</strong>
                {{ $result['earned'] ? "Du bekommst {$result['earned']} Punkte." : 'Die Punkte für diese Aufgabe hast du schon.' }}
            @else
                <strong>Noch nicht richtig.</strong> {{ $result['feedback'] ?: 'Versuch es noch einmal.' }}
            @endif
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
                <a class="button" href="{{ route('tasks.show', $next) }}">Nächste Aufgabe</a>
            @else
                <a class="button" href="{{ route('categories.index') }}">Zur Übersicht</a>
            @endif
        </p>
    @endif

    <form method="post" action="{{ route('tasks.answer', $task) }}" @class(['card', 'answer', 'with-map' => $type->usesMap()])>
        @csrf
        @if ($type->usesMap())
            <div class="map" data-task-map="{{ $type->value }}" data-map="{{ json_encode($task->mapData()) }}"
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
                <x-field name="value" type="number" step="any" required
                    :label="'Deine Antwort'.(($task->config['unit'] ?? null) ? ' in '.$task->config['unit'] : '')" />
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
            @endif
            <button class="button">Antwort prüfen</button>
        </div>
    </form>
</x-layout>
