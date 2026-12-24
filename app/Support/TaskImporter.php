<?php

namespace App\Support;

use App\Http\Requests\TaskRequest;
use App\Models\Category;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use JsonException;

/** Spielt Aufgaben aus JSON-Dateien ein. Das Format ist in aufgaben/README.md beschrieben. */
final class TaskImporter
{
    /**
     * Legt nur an, was noch fehlt. Bestehende Kategorien und Aufgaben bleiben unverändert.
     * Ist ein Eintrag fehlerhaft, wird aus der ganzen Datei nichts übernommen.
     *
     * @return array{created: int, skipped: int}
     *
     * @throws InvalidArgumentException mit einer Meldung für den Admin
     */
    public function import(string $path): array
    {
        $data = $this->read($path);

        return DB::transaction(function () use ($data) {
            $category = Category::firstOrCreate(
                ['name' => $data['category']['name']],
                [
                    'description' => $data['category']['description'] ?? null,
                    'position' => $data['category']['position'] ?? (int) Category::max('position') + 1,
                ],
            );
            $result = ['created' => 0, 'skipped' => 0];

            foreach ($data['tasks'] as $index => $task) {
                $attributes = $this->validated($category, $task, $index + 1);
                $created = $category->tasks()
                    ->firstOrCreate(['title' => $attributes['title']], $attributes)
                    ->wasRecentlyCreated;
                $result[$created ? 'created' : 'skipped']++;
            }

            return $result;
        });
    }

    /** @return array{category: array<string, mixed>, tasks: list<array<string, mixed>>} */
    private function read(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException('Die Datei gibt es nicht oder sie ist nicht lesbar.');
        }

        try {
            $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("Kein gültiges JSON: {$exception->getMessage()}");
        }

        $validator = Validator::make(is_array($data) ? $data : [], [
            'category' => ['required', 'array'],
            'category.name' => ['required', 'string', 'max:255'],
            'category.description' => ['nullable', 'string', 'max:2000'],
            'category.position' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'tasks' => ['required', 'list'],
            'tasks.*' => ['array'],
            'tasks.*.type' => ['string'],
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException(implode(' ', $validator->errors()->all()));
        }

        return $data;
    }

    /**
     * Prüft eine Aufgabe mit denselben Regeln wie das Formular im Adminbereich.
     *
     * @param  array<string, mixed>  $task
     * @return array<string, mixed>
     */
    private function validated(Category $category, array $task, int $number): array
    {
        $request = TaskRequest::create('/', 'POST', [
            'position' => (int) $category->tasks()->max('position') + 1,
            ...$task,
            'category_id' => $category->id,
        ]);
        $request->setContainer(app())->setRedirector(app(Redirector::class));

        try {
            $request->validateResolved();
        } catch (ValidationException $exception) {
            $title = is_string($task['title'] ?? null) ? " „{$task['title']}“" : '';

            throw new InvalidArgumentException("Aufgabe {$number}{$title}: ".implode(' ', $exception->validator->errors()->all()));
        }

        return $request->taskData();
    }
}
