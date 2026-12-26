<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Task;

/** Gegenstück zum TaskImporter, das Format ist in aufgaben/README.md beschrieben. */
final class TaskExporter
{
    /** @return array{category: array<string, mixed>, tasks: list<array<string, mixed>>} */
    public function category(Category $category): array
    {
        return [
            'category' => $category->only(['name', 'description', 'picture', 'position']),
            'tasks' => $category->tasks->map($this->task(...))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function task(Task $task): array
    {
        $config = $task->config;

        if ($task->startsFromPoint()) {
            $config['declination'] ??= Task::DEFAULT_DECLINATION;
        }

        return [
            ...$task->only(['title', 'location', 'description', 'explanation']),
            'type' => $task->type->value,
            'config' => $config,
            'points' => $task->points,
            'penalty' => $task->penalty,
            ...($task->startsFromPoint() ? ['hint_cost' => $task->hint_cost] : []),
            'is_published' => $task->is_published,
            'position' => $task->position,
        ];
    }
}
