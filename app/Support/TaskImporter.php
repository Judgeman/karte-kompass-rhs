<?php

namespace App\Support;

use App\Http\Requests\TaskRequest;
use App\Models\Category;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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
     * @param  list<string>|null  $titles  nur diese Aufgaben, sonst alle
     * @return array{created: int, skipped: int}
     *
     * @throws InvalidArgumentException mit einer Meldung für den Admin
     */
    public function import(string $path, ?array $titles = null): array
    {
        $entries = $this->read($path);

        if ($titles !== null) {
            $entries = array_map(fn (array $entry) => [
                ...$entry,
                'tasks' => array_values(array_filter($entry['tasks'], fn (array $task) => in_array($task['title'] ?? null, $titles, true))),
            ], $entries);
            // Sonst entstünden leere Kategorien
            $entries = array_filter($entries, fn (array $entry) => $entry['tasks'] !== []);
        }

        return DB::transaction(function () use ($entries) {
            $result = ['created' => 0, 'skipped' => 0];

            foreach ($entries as $entry) {
                $category = Category::firstOrCreate(
                    ['name' => $entry['category']['name']],
                    [
                        'description' => $entry['category']['description'] ?? null,
                        'picture' => $entry['category']['picture'] ?? 'hill',
                        'position' => $entry['category']['position'] ?? (int) Category::max('position') + 1,
                    ],
                );

                foreach ($entry['tasks'] as $index => $task) {
                    $attributes = $this->validated($category, $task, $index + 1);
                    $created = $category->tasks()
                        ->firstOrCreate(['title' => $attributes['title']], $attributes)
                        ->wasRecentlyCreated;
                    $result[$created ? 'created' : 'skipped']++;
                }
            }

            return $result;
        });
    }

    /**
     * Eine Datei enthält eine Kategorie oder eine Liste davon.
     *
     * @return list<array{category: array<string, mixed>, tasks: list<array<string, mixed>>}>
     */
    private function read(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException('Die Datei gibt es nicht oder sie ist nicht lesbar.');
        }

        try {
            // Manche Windows-Programme stellen der Datei ein unsichtbares BOM voran
            $json = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($path));
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("Kein gültiges JSON: {$exception->getMessage()}");
        }

        $entries = is_array($data) && array_is_list($data) && $data !== [] ? $data : [$data];

        foreach ($entries as $entry) {
            $this->validateEntry($entry);
        }

        return $entries;
    }

    private function validateEntry(mixed $entry): void
    {
        $validator = Validator::make(is_array($entry) ? $entry : [], [
            'category' => ['required', 'array'],
            'category.name' => ['required', 'string', 'max:255'],
            'category.description' => ['nullable', 'string', 'max:2000'],
            'category.picture' => ['nullable', Rule::in(array_keys(Category::PICTURES))],
            'category.position' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'tasks' => ['present', 'list'],
            'tasks.*' => ['array'],
            'tasks.*.type' => ['string'],
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException(implode(' ', $validator->errors()->all()));
        }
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

            throw new InvalidArgumentException("Kategorie „{$category->name}“, Aufgabe {$number}{$title}: ".implode(' ', $exception->validator->errors()->all()));
        }

        return $request->taskData();
    }
}
