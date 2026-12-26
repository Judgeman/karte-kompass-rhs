@props(['tasks', 'location' => null])
{{-- Mit location bleiben „Zurück“ und „Nächste Aufgabe“ an diesem Ort --}}
@php $current = $tasks->firstWhere('solved', false); @endphp
<ol class="trail card">
    @foreach ($tasks as $task)
        <li @class(['solved' => $task->solved, 'current' => $task->is($current)])>
            <span class="station" aria-hidden="true">{{ $task->solved ? '✓' : $loop->iteration }}</span>
            <div>
                <a href="{{ route('tasks.show', ['task' => $task, 'ort' => $location]) }}">{{ $task->title }}</a>
                <span class="help">{{ $task->type->label() }}@if (! $location && $task->location), {{ $task->location }}@endif</span>
            </div>
            <span class="points">{{ $task->solved ? 'gelöst' : $task->points.' Punkte' }}</span>
        </li>
    @endforeach
</ol>
