<x-layout title="Aufgaben">
    <h1>Hallo {{ auth()->user()->name }}</h1>
    <p class="lead">Du hast bisher <strong>{{ $points }} Punkte</strong> gesammelt.</p>

    @if ($categories->isEmpty())
        <p class="card">Hier gibt es noch keine Aufgaben. Schau bald wieder vorbei.</p>
    @endif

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
</x-layout>
