<x-layout :title="$location ? 'Aufgaben in '.$location : 'Aufgaben'">
    <h1>Hallo {{ auth()->user()->name }}</h1>
    <p class="lead">Du hast bisher <strong>{{ $points }} Punkte</strong> gesammelt.</p>

    @if ($categories->isEmpty())
        <p class="card">Hier gibt es noch keine Aufgaben. Schau bald wieder vorbei.</p>
    @endif

    @if ($locations->isNotEmpty())
        <nav class="filter" aria-label="Nach Ort filtern">
            <a href="{{ route('categories.index') }}" @if (! $location) aria-current="true" @endif>Alle Orte</a>
            @foreach ($locations as $name => $tasks)
                <a href="{{ route('categories.index', ['ort' => $name]) }}" @if ($location === (string) $name) aria-current="true" @endif>
                    {{ $name }} <span class="count" aria-label="{{ $tasks->where('solved', true)->count() }} von {{ $tasks->count() }} gelöst">{{ $tasks->where('solved', true)->count() }}/{{ $tasks->count() }}</span></a>
            @endforeach
        </nav>
    @endif

    @if ($location)
        @php
            $total = $locations[$location]->count();
            $solved = $locations[$location]->where('solved', true)->count();
        @endphp
        <div class="progress">
            <progress value="{{ $solved }}" max="{{ $total }}" aria-label="Fortschritt in {{ $location }}"></progress>
            <span>{{ $solved === $total ? "Geschafft! Du hast alle Aufgaben in {$location} gelöst." : "{$solved} von {$total} Aufgaben in {$location} gelöst" }}</span>
        </div>
        @foreach ($categories as $category)
            @php $tasks = $category->publishedTasks->where('location', $location); @endphp
            @if ($tasks->isNotEmpty())
                <h2>{{ $category->name }}</h2>
                <x-task-list :$tasks :$location />
            @endif
        @endforeach
    @else
        <ul class="grid">
            @foreach ($categories as $category)
                @php
                    $total = $category->publishedTasks->count();
                    $solved = $category->publishedTasks->where('solved', true)->count();
                @endphp
                <li class="card category">
                    <h2><a href="{{ route('categories.show', $category) }}">{{ $category->name }}</a></h2>
                    @if ($category->description)
                        <p>{{ $category->description }}</p>
                    @endif
                    <div class="progress">
                        <progress value="{{ $solved }}" max="{{ $total }}" aria-label="Fortschritt in {{ $category->name }}"></progress>
                        <span>{{ $solved }} von {{ $total }} gelöst</span>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
