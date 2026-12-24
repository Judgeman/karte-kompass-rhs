<?php

namespace App\Http\Controllers;

use App\Enums\TaskType;
use App\Models\Task;
use App\Support\AnswerChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function show(Request $request, Task $task): View
    {
        $this->ensureVisible($request, $task);

        $solution = $task->solutions()->whereBelongsTo($request->user())->first();

        $next = $task->category->publishedTasks()
            ->whereKeyNot($task->id)
            ->whereDoesntHave('solutions', fn ($query) => $query->whereBelongsTo($request->user()))
            ->first();

        return view('tasks.show', compact('task', 'solution', 'next'));
    }

    public function answer(Request $request, Task $task): RedirectResponse
    {
        $this->ensureVisible($request, $task);

        $messages = $task->type === TaskType::MapPoint
            ? ['required' => 'Setze zuerst einen Punkt auf der Karte.']
            : [];
        $answer = $request->validate(AnswerChecker::rules($task->type), $messages);
        $result = AnswerChecker::check($task, $answer);

        $earned = DB::transaction(function () use ($request, $task, $answer, $result) {
            $user = $request->user();
            $user->attempts()->create([
                'task_id' => $task->id,
                'answer' => $answer,
                'is_correct' => $result->correct,
            ]);

            if (! $result->correct) {
                return 0;
            }

            $solution = $user->solutions()->firstOrCreate(['task_id' => $task->id], ['points' => $task->points]);

            return $solution->wasRecentlyCreated ? $solution->points : 0;
        });

        return redirect()->route('tasks.show', $task)
            ->withInput($answer)
            ->with('result', [
                'correct' => $result->correct,
                'feedback' => $result->feedback,
                'earned' => $earned,
            ]);
    }

    private function ensureVisible(Request $request, Task $task): void
    {
        abort_unless($task->is_published || $request->user()->is_admin, 404);
    }
}
