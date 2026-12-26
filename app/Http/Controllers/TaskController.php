<?php

namespace App\Http\Controllers;

use App\Enums\TaskType;
use App\Models\Task;
use App\Models\User;
use App\Support\AnswerChecker;
use App\Support\CheckResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function show(Request $request, Task $task): View
    {
        $this->ensureVisible($request, $task);

        $user = $request->user();
        $location = $this->location($request, $task);
        $candidates = $location === null
            ? $task->category->publishedTasks()
            : Task::inLocation($location);
        $stations = $candidates
            ->withExists(['solutions as solved' => fn ($query) => $query->whereBelongsTo($user)])
            ->get();

        return view('tasks.show', [
            'task' => $task,
            'solution' => $task->solutions()->whereBelongsTo($user)->first(),
            'available' => $task->availablePoints($user),
            'hintUsed' => $task->hintUses()->whereBelongsTo($user)->exists(),
            'stations' => $stations,
            'next' => $stations->first(fn (Task $station) => ! $station->solved && $station->isNot($task)),
            'location' => $location,
        ]);
    }

    public function answer(Request $request, Task $task): RedirectResponse
    {
        $this->ensureVisible($request, $task);

        $messages = $task->type === TaskType::MapPoint
            ? ['required' => 'Setze zuerst einen Punkt auf der Karte.']
            : [];
        $answer = $request->validate(AnswerChecker::rules($task), $messages);
        $result = AnswerChecker::check($task, $answer);

        $stored = AnswerChecker::storable($task, $answer);

        $before = $request->user()->totalPoints();
        $message = DB::transaction(function () use ($request, $task, $stored, $result) {
            // Sperrt die Zeile, damit ein Doppelklick nicht zweimal gewertet wird. Bewusst als Schreibzugriff ganz am
            // Anfang: Nur so wartet SQLite auf andere, statt mit „database is locked“ abzubrechen.
            User::whereKey($request->user()->id)->touch();

            return $this->record($request->user(), $task, $stored, $result);
        });

        return redirect()->route('tasks.show', ['task' => $task, 'ort' => $this->location($request, $task)])
            ->withInput($stored)
            ->with('result', [
                'correct' => $result->correct,
                'message' => $message,
                'gained' => $request->user()->totalPoints() - $before,
            ]);
    }

    /** Schaltet die Lösungshilfe frei und zieht ihren Preis von den möglichen Punkten ab. */
    public function hint(Request $request, Task $task): RedirectResponse
    {
        $this->ensureVisible($request, $task);
        abort_if($task->hint() === null, 404);

        // Nach dem Lösen ist die Hilfe ohnehin zu sehen
        if (! $task->solutions()->whereBelongsTo($request->user())->exists()) {
            $request->user()->hintUses()->createOrFirst(['task_id' => $task->id], ['points' => $task->hint_cost]);
        }

        return redirect()->route('tasks.show', ['task' => $task, 'ort' => $this->location($request, $task)]);
    }

    /**
     * Speichert den Versuch, schreibt Punkte gut und liefert die Rückmeldung.
     *
     * @param  array<string, mixed>  $answer
     */
    private function record(User $user, Task $task, array $answer, CheckResult $result): string
    {
        $alreadySolved = $task->solutions()->whereBelongsTo($user)->exists();
        $before = $task->availablePoints($user);
        $repeated = ! $result->correct && $task->attempts()->whereBelongsTo($user)->get()
            ->contains(fn ($attempt) => AnswerChecker::isSameAnswer($task, $attempt->answer, $answer));

        if (! $repeated) {
            $user->attempts()->create([
                'task_id' => $task->id,
                'answer' => $answer,
                'is_correct' => $result->correct,
            ]);
        }

        if ($result->correct) {
            if ($alreadySolved) {
                return 'Die Aufgabe hattest du schon gelöst, die Punkte zählen nur einmal.';
            }
            $user->solutions()->create(['task_id' => $task->id, 'points' => $before]);

            return $before > 0
                ? "Du bekommst {$before} Punkte."
                : 'Punkte gibt es nach so vielen Fehlversuchen keine mehr, gelöst ist die Aufgabe trotzdem.';
        }

        if ($alreadySolved) {
            return trim($result->feedback.' Deine Punkte behältst du.');
        }
        if ($repeated) {
            return trim($result->feedback.' Diese Antwort hattest du schon, sie kostet keine weiteren Punkte.');
        }

        $after = $task->availablePoints($user);
        $cost = $before - $after;

        return trim($result->feedback.' '.($cost > 0 ? "Das kostet {$cost} Punkte, möglich sind noch {$after}." : 'Versuch es noch einmal.'));
    }

    /** Der Ort, wenn die Aufgabe über den Ortsfilter geöffnet wurde */
    private function location(Request $request, Task $task): ?string
    {
        return $task->location !== null && $request->query('ort') === $task->location ? $task->location : null;
    }

    private function ensureVisible(Request $request, Task $task): void
    {
        abort_unless($task->is_published || $request->user()->is_admin, 404);
    }
}
