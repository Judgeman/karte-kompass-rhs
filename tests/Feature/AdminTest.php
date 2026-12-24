<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    private function taskInput(array $overrides = []): array
    {
        return [
            'category_id' => Category::factory()->create()->id,
            'title' => 'Neu', 'description' => 'Text', 'points' => 10, 'position' => 0, 'is_published' => 1,
            'type' => 'choice',
            'config' => ['options' => ['A', '', 'C', '', '', ''], 'correct' => 2],
            ...$overrides,
        ];
    }

    public function test_normal_users_have_no_access(): void
    {
        $task = Task::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertForbidden();
        $this->post('/admin/kategorien', ['name' => 'X', 'position' => 0])->assertForbidden();
        $this->post('/admin/aufgaben', $this->taskInput())->assertForbidden();
        $this->delete("/admin/aufgaben/{$task->id}")->assertForbidden();
        $this->assertModelExists($task);
    }

    public function test_manage_categories(): void
    {
        $this->admin();
        $this->get('/admin/aufgaben/create')->assertRedirect('/admin/kategorien/create');

        $this->post('/admin/kategorien', ['name' => 'Karte', 'position' => 1])->assertRedirect('/admin');
        $category = Category::sole();
        $this->get("/admin/kategorien/{$category->id}/edit")->assertOk();
        $this->put("/admin/kategorien/{$category->id}", ['name' => 'Kartenkunde', 'position' => 1]);
        $this->assertSame('Kartenkunde', $category->fresh()->name);

        $task = Task::factory()->for($category)->create();
        $this->delete("/admin/kategorien/{$category->id}")->assertSessionHas('error');
        $this->assertModelExists($category);

        $this->delete("/admin/aufgaben/{$task->id}");
        $this->delete("/admin/kategorien/{$category->id}");
        $this->assertModelMissing($category);
    }

    public function test_empty_options_are_removed_and_correct_index_moves_along(): void
    {
        $this->admin()->post('/admin/aufgaben', $this->taskInput())->assertSessionHasNoErrors();

        $task = Task::sole();
        $this->assertSame(['options' => ['A', 'C'], 'correct' => 1], $task->config);
        $this->get('/admin')->assertSee('Neu');
        $this->get("/admin/aufgaben/{$task->id}/edit")->assertOk();
    }

    public function test_correct_option_must_not_be_empty(): void
    {
        $this->admin()->post('/admin/aufgaben', $this->taskInput([
            'config' => ['options' => ['A', 'B', ''], 'correct' => 2],
        ]))->assertSessionHasErrors('config.correct');
    }

    public function test_config_is_validated_per_type(): void
    {
        $this->admin();

        $this->post('/admin/aufgaben', $this->taskInput(['type' => 'map_point']))->assertSessionHasErrors(['config.lat', 'config.lng']);
        $this->post('/admin/aufgaben', $this->taskInput(['type' => 'quatsch']))->assertSessionHasErrors('type');
        $this->post('/admin/aufgaben', $this->taskInput(['type' => 'bearing', 'config' => [
            'from_lat' => 51, 'from_lng' => 9, 'to_lat' => 51, 'to_lng' => 9, 'tolerance' => 5,
        ]]))->assertSessionHasErrors('config.to_lat');
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_changing_points_keeps_points_already_earned(): void
    {
        $task = Task::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user)->post("/aufgaben/{$task->id}", ['option' => 1]);

        $this->admin()->put("/admin/aufgaben/{$task->id}", $this->taskInput(['points' => 50]))->assertSessionHasNoErrors();

        $this->assertSame(50, $task->fresh()->points);
        $this->assertSame(10, $user->totalPoints());
    }
}
