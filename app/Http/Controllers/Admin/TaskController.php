<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TaskType;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaskRequest;
use App\Models\Category;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (Category::doesntExist()) {
            return redirect()->route('admin.categories.create')
                ->with('error', 'Lege zuerst eine Kategorie an, dann kannst du Aufgaben einstellen.');
        }

        return $this->form(new Task([
            'category_id' => $request->integer('kategorie') ?: null,
            'type' => TaskType::Choice,
            'points' => 10,
            'penalty' => 3,
            'position' => 0,
            'config' => [],
        ]));
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        Task::create($request->taskData());

        return redirect()->route('admin.dashboard')->with('status', 'Aufgabe angelegt.');
    }

    public function edit(Task $task): View
    {
        return $this->form($task);
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        $task->fill($request->taskData());
        $solutionChanged = $task->getOriginal('type') !== $task->type || $task->getOriginal('config') != $task->config;
        $task->save();

        if ($solutionChanged) {
            // Wer an der alten Lösung gescheitert ist oder dafür Hilfe gekauft hat, soll keine Punkte verlieren
            $task->attempts()->where('is_correct', false)->delete();
            $task->hintUses()->delete();
        }

        return redirect()->route('admin.dashboard')->with('status', 'Aufgabe gespeichert.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $task->delete();

        return redirect()->route('admin.dashboard')->with('status', 'Aufgabe gelöscht.');
    }

    private function form(Task $task): View
    {
        return view('admin.task-form', [
            'task' => $task,
            'categories' => Category::orderBy('position')->orderBy('name')->get(),
            'types' => TaskType::cases(),
            'locations' => Task::whereNotNull('location')->distinct()->orderBy('location')->pluck('location'),
        ]);
    }
}
