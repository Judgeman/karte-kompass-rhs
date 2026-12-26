<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function task(string $title, ?string $location, int $category = 1, array $attributes = []): Task
    {
        $category = Category::firstOrCreate(['name' => "Kategorie {$category}"], ['position' => $category]);

        return Task::factory()->for($category)->create(['title' => $title, 'location' => $location] + $attributes);
    }

    public function test_filter_shows_all_tasks_of_a_location_across_categories(): void
    {
        $this->task('Eins', 'Bad Hersfeld');
        $this->task('Zwei', 'Bad Hersfeld', 2);
        $this->task('Drei', 'Bebra');
        $this->task('Vier', null);
        $this->task('Entwurf', 'Bad Hersfeld', 1, ['is_published' => false]);
        $this->task('Fünf', 'Geheimort', 1, ['is_published' => false]);

        $this->get('/kategorien')->assertSeeInOrder(['Alle Orte', 'Bad Hersfeld', '0/2', 'Bebra', '0/1'])->assertDontSee('Geheimort');
        $this->get('/kategorien?ort=Bad+Hersfeld')->assertSeeInOrder(['0 von 2 Aufgaben in Bad Hersfeld', 'Kategorie 1', 'Eins', 'Kategorie 2', 'Zwei'])
            ->assertDontSee('Drei')->assertDontSee('Vier')->assertDontSee('Entwurf');
    }

    public function test_unknown_location_shows_everything(): void
    {
        $this->task('Eins', 'Bebra');

        $this->get('/kategorien?ort=Nirgendwo')->assertOk()->assertSee('Kategorie 1')->assertDontSee('Nirgendwo');
        $this->get('/kategorien?ort[]=x')->assertOk();
    }

    public function test_no_filter_without_locations(): void
    {
        $this->task('Eins', null);

        $this->get('/kategorien')->assertOk()->assertDontSee('Alle Orte');
    }

    public function test_solving_stays_in_the_location(): void
    {
        $first = $this->task('Eins', 'Bebra', 2);
        $this->task('Andere', 'Rotenburg', 2);
        $second = $this->task('Zwei', 'Bebra', 1);

        $this->post("/aufgaben/{$first->id}?ort=Bebra", ['option' => $first->config['correct']])->assertRedirect("/aufgaben/{$first->id}?ort=Bebra");
        $this->get("/aufgaben/{$first->id}?ort=Bebra")->assertSee('Aufgaben in Bebra')->assertSee("/aufgaben/{$second->id}?ort=Bebra", false);

        $this->post("/aufgaben/{$second->id}?ort=Bebra", ['option' => $second->config['correct']]);
        $this->get("/aufgaben/{$second->id}?ort=Bebra")->assertSee('Zur Übersicht')->assertDontSee('Nächste Aufgabe');
        $this->get('/kategorien?ort=Bebra')->assertSee('Geschafft! Du hast alle Aufgaben in Bebra gelöst.');
    }

    public function test_without_filter_the_next_task_comes_from_the_category(): void
    {
        $first = $this->task('Eins', 'Bebra');
        $second = $this->task('Zwei', 'Rotenburg');
        $this->post("/aufgaben/{$first->id}", ['option' => $first->config['correct']])->assertRedirect("/aufgaben/{$first->id}");

        $this->get("/aufgaben/{$first->id}?ort=Rotenburg")->assertSee("/aufgaben/{$second->id}\"", false)->assertDontSee('?ort=', false);
    }

    public function test_admin_sets_the_location(): void
    {
        $task = $this->task('Eins', null)->refresh();
        $input = $task->only('category_id', 'title', 'description', 'points', 'penalty', 'position') + ['type' => $task->type->value, 'config' => $task->config];
        $this->actingAs(User::factory()->admin()->create());

        $this->put("/admin/aufgaben/{$task->id}", ['location' => ' Bebra '] + $input)->assertSessionHasNoErrors();
        $this->assertSame('Bebra', $task->refresh()->location);
        $this->get('/admin/aufgaben/create')->assertSee('<option value="Bebra">', false);

        $this->put("/admin/aufgaben/{$task->id}", ['location' => ''] + $input)->assertSessionHasNoErrors();
        $this->assertNull($task->refresh()->location);
    }

    public function test_migration_adds_locations_to_existing_examples(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertNull(Task::firstWhere('title', 'Welcher Ort ist gemeint?')->location, 'Der Ort wäre die Lösung');

        $migration = require database_path('migrations/2026_01_05_000000_add_location_to_tasks.php');
        // Später hinzugekommene Beispiele kennt die Migration nicht, die bringen ihren Ort selbst mit
        $titles = array_merge(...array_values((new \ReflectionClassConstant($migration, 'EXAMPLES'))->getValue()));
        $locations = fn () => Task::whereIn('title', $titles)->orderBy('id')->pluck('location', 'title')->all();
        $expected = $locations();
        $this->assertCount(count($titles), $expected);
        $migration->down();
        $migration->up();

        $this->assertSame($expected, $locations());
    }
}
