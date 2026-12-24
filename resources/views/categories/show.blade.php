<x-layout :title="$category->name">
    <p class="back"><a href="{{ route('categories.index') }}">Alle Kategorien</a></p>
    <h1>{{ $category->name }}</h1>
    @if ($category->description)
        <p class="lead">{{ $category->description }}</p>
    @endif

    @if ($tasks->isEmpty())
        <p class="card">In dieser Kategorie gibt es noch keine Aufgaben.</p>
    @else
        <ol class="task-list card">
            @foreach ($tasks as $task)
                <li @class(['solved' => $task->solved])>
                    <div>
                        <a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a>
                        <span class="help">{{ $task->type->label() }}</span>
                    </div>
                    <span class="points">{{ $task->solved ? '✓ gelöst' : $task->points.' Punkte' }}</span>
                </li>
            @endforeach
        </ol>
    @endif
</x-layout>
