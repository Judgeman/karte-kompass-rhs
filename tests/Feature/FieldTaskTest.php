<?php

namespace Tests\Feature;

use App\Enums\TaskType;
use App\Models\Attempt;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FieldTaskTest extends TestCase
{
    use RefreshDatabase;

    /** Ziel 111 m nördlich des Ausgangspunkts */
    private const CONFIG = [
        'grid' => 'utmref', 'mode' => 'bearing', 'show_map' => true, 'tolerance' => 30,
        'lat' => 51.00123, 'lng' => 9.00456, 'from_lat' => 51.00023, 'from_lng' => 9.00456,
        'view_lat' => 51.001, 'view_lng' => 9.005, 'view_zoom' => 16,
    ];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function task(array $config = []): Task
    {
        return Task::factory()->create(['type' => TaskType::Field, 'penalty' => 3, 'config' => $config + self::CONFIG]);
    }

    private function arrive(Task $task, float $lat, float $accuracy = 8)
    {
        return $this->post("/aufgaben/{$task->id}", ['lat' => $lat, 'lng' => 9.00456, 'accuracy' => $accuracy]);
    }

    public function test_position_inside_radius_solves_the_task(): void
    {
        $task = $this->task();

        $this->arrive($task, 51.00143)->assertSessionHasNoErrors();

        $this->assertTrue(session('result')['correct']);
        $this->assertSame(10, $this->user->totalPoints());
    }

    public function test_wrong_place_costs_points_only_once(): void
    {
        $task = $this->task();

        $this->arrive($task, 51.00223);
        $this->assertStringContainsString('noch etwa 111 m', session('result')['message']);
        $this->arrive($task, 51.00228);
        $this->assertSame(7, $task->availablePoints($this->user), 'GPS-Schwankung am selben Ort kostet nichts');
        $this->arrive($task, 51.00323);
        $this->assertSame(4, $task->availablePoints($this->user));
    }

    public function test_inaccurate_gps_does_not_count(): void
    {
        $task = $this->task();

        $this->arrive($task, 51.00123, 80)->assertSessionHasErrors('accuracy');
        $this->post("/aufgaben/{$task->id}", ['lat' => 51, 'lng' => 9])->assertSessionHasErrors('accuracy');

        $this->assertDatabaseCount('attempts', 0);
    }

    public function test_location_is_not_stored(): void
    {
        $this->arrive($this->task(), 51.00223);

        $this->assertSame(['distance' => 111], Attempt::sole()->answer);
        $this->assertNull(session()->getOldInput('lat'));
    }

    public function test_target_is_not_revealed_when_a_bearing_is_given(): void
    {
        $task = $this->task();

        $this->get("/aufgaben/{$task->id}")->assertOk()
            ->assertSeeInOrder(['Ausgangspunkt', '32U NB', 'Marschrichtung', '0°', 'Entfernung', '111 m'])
            ->assertSee('data-task-map', false)
            ->assertDontSee('51.00123');
    }

    public function test_coordinate_mode_and_hidden_map(): void
    {
        $utmref = $this->task(['mode' => 'coordinate', 'show_map' => false]);
        $this->get("/aufgaben/{$utmref->id}")->assertOk()->assertSee('Zielkoordinate')
            ->assertDontSee('Marschrichtung')->assertDontSee('data-task-map', false);

        $degrees = $this->task(['mode' => 'coordinate', 'grid' => 'geo']);
        $this->get("/aufgaben/{$degrees->id}")->assertSee("N 51° 0,074' E 9° 0,274'");
    }

    public function test_admin_creates_field_tasks(): void
    {
        $input = fn (array $config) => [
            'category_id' => Category::factory()->create()->id, 'title' => 'Draußen', 'description' => 'Los', 'type' => 'field',
            'points' => 10, 'penalty' => 3, 'position' => 0, 'config' => $config,
        ];
        $config = ['show_map' => '1'] + self::CONFIG;
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/aufgaben', $input(['from_lat' => 51.0010] + $config))->assertSessionHasErrors('config.lat');
        $this->post('/admin/aufgaben', $input(array_diff_key($config, ['from_lat' => 0])))->assertSessionHasErrors('config.from_lat');
        $this->post('/admin/aufgaben', $input($config))->assertSessionHasNoErrors();
        $this->assertTrue(Task::sole()->showsMap());

        // Ohne Marschrichtung wird ein mitgeschickter Ausgangspunkt nicht gespeichert
        $this->put('/admin/aufgaben/'.Task::sole()->id, $input(array_diff_key(['mode' => 'coordinate'] + $config, ['show_map' => 0])))->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('from_lat', Task::sole()->config);
        $this->assertFalse(Task::sole()->showsMap());
        $this->get('/admin/aufgaben/'.Task::sole()->id.'/edit')->assertOk();
    }

    public function test_examples_start_as_drafts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, Task::where('type', TaskType::Field)->where('is_published', false)->count());
        $this->get('/kategorien')->assertDontSee('Im Gelände');
    }
}
