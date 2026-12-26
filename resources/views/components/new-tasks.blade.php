@php($newTasks = app(App\Support\BundledTasks::class)->available())
@if ($newTasks->isNotEmpty())
    <section class="notice new-tasks" aria-labelledby="new-tasks">
        <h2 id="new-tasks">{{ $newTasks->count() === 1 ? '1 neue Aufgabe' : "{$newTasks->count()} neue Aufgaben" }} verfügbar</h2>
        <p>Sie gehören zu deiner Version der App. Beim Einspielen bleiben deine Aufgaben und alle Punkte unverändert.</p>
        <details>
            <summary>Aufgaben ansehen</summary>
            <ul>
                @foreach ($newTasks->groupBy(fn ($task) => $task['location'] ?? 'Ohne Ort')->sortKeys() as $location => $tasks)
                    <li><strong>{{ $location }}:</strong> {{ $tasks->map(fn ($task) => $task['title'].($task['draft'] ? ' (Entwurf)' : ''))->implode(', ') }}</li>
                @endforeach
            </ul>
        </details>
        <div class="actions">
            <form method="post" action="{{ route('admin.new-tasks.store') }}">@csrf<button class="button">Einspielen</button></form>
            <form method="post" action="{{ route('admin.new-tasks.destroy') }}">@csrf @method('DELETE')<button class="link action">Nicht mehr anzeigen</button></form>
        </div>
    </section>
@endif
