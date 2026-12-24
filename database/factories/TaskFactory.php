<?php

namespace Database\Factories;

use App\Enums\TaskType;
use App\Models\Category;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Task> */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => 'Testaufgabe',
            'description' => 'Was ist richtig?',
            'type' => TaskType::Choice,
            'config' => ['options' => ['Falsch', 'Richtig'], 'correct' => 1],
            'points' => 10,
            'position' => 0,
            'is_published' => true,
        ];
    }
}
