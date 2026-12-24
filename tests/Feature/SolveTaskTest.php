<?php

namespace Tests\Feature;

use App\Enums\TaskType;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SolveTaskTest extends TestCase
{
    use RefreshDatabase;

    private const POINT = ['lat' => 51.3, 'lng' => 9.4, 'tolerance' => 100, 'view_lat' => 51.31, 'view_lng' => 9.41, 'view_zoom' => 13];

    private const NORTH = ['from_lat' => 51, 'from_lng' => 9, 'to_lat' => 51.01, 'to_lng' => 9, 'tolerance' => 5];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    #[DataProvider('answers')]
    public function test_answers_are_checked(TaskType $type, array $config, array $answer, bool $correct): void
    {
        $task = Task::factory()->create(['type' => $type, 'config' => $config]);

        $this->post("/aufgaben/{$task->id}", $answer)->assertSessionHasNoErrors()->assertRedirect("/aufgaben/{$task->id}");

        $this->assertSame($correct, session('result')['correct']);
        $this->assertSame($correct ? 10 : 0, $this->user->totalPoints());
        $this->assertDatabaseCount('attempts', 1);
        $this->get("/aufgaben/{$task->id}")->assertOk();
    }

    public static function answers(): array
    {
        $choice = ['options' => ['A', 'B'], 'correct' => 1];
        $number = ['value' => 0.3, 'tolerance' => 0.1, 'unit' => 'km'];

        return [
            'Auswahl richtig' => [TaskType::Choice, $choice, ['option' => 1], true],
            'Auswahl falsch' => [TaskType::Choice, $choice, ['option' => 0], false],
            'Zahl an der Toleranzgrenze' => [TaskType::Number, $number, ['value' => '0.4'], true],
            'Zahl außerhalb' => [TaskType::Number, $number, ['value' => '0.41'], false],
            'Koordinaten richtig' => [TaskType::Coordinates, self::POINT, ['lat' => "N 51° 18,0'", 'lng' => "E 9° 24,0'"], true],
            'Koordinaten falsch' => [TaskType::Coordinates, self::POINT, ['lat' => '51,3', 'lng' => '9,5'], false],
            'Punkt richtig' => [TaskType::MapPoint, self::POINT, ['lat' => 51.3005, 'lng' => 9.4], true],
            'Punkt falsch' => [TaskType::MapPoint, self::POINT, ['lat' => 51.302, 'lng' => 9.4], false],
            'Peilung über Nord hinweg' => [TaskType::Bearing, self::NORTH, ['value' => 356], true],
            'Peilung 360' => [TaskType::Bearing, self::NORTH, ['value' => 360], true],
            'Gegenrichtung' => [TaskType::Bearing, self::NORTH, ['value' => 180], false],
        ];
    }

    public function test_points_are_awarded_only_once(): void
    {
        $task = Task::factory()->create();

        $this->post("/aufgaben/{$task->id}", ['option' => 1]);
        $this->post("/aufgaben/{$task->id}", ['option' => 1]);

        $this->assertSame(10, $this->user->totalPoints());
        $this->assertSame(0, session('result')['earned']);
    }

    public function test_unreadable_coordinates_do_not_count_as_attempt(): void
    {
        $task = Task::factory()->create(['type' => TaskType::Coordinates, 'config' => self::POINT]);

        $this->post("/aufgaben/{$task->id}", ['lat' => 'hier', 'lng' => '9,4'])->assertSessionHasErrors('lat');

        $this->assertDatabaseCount('attempts', 0);
    }

    public function test_wanted_map_point_and_explanation_stay_hidden_until_solved(): void
    {
        $task = Task::factory()->create([
            'type' => TaskType::MapPoint, 'config' => [...self::POINT, 'lat' => 51.31234], 'explanation' => 'Der Trick',
        ]);

        $this->get("/aufgaben/{$task->id}")->assertOk()->assertDontSee('51.31234')->assertDontSee('Der Trick');
        $this->post("/aufgaben/{$task->id}", ['lat' => 51.31234, 'lng' => 9.4]);
        $this->get("/aufgaben/{$task->id}")->assertSee('Der Trick');
    }

    public function test_drafts_are_hidden_from_users(): void
    {
        $task = Task::factory()->create(['is_published' => false]);

        $this->get("/aufgaben/{$task->id}")->assertNotFound();
        $this->post("/aufgaben/{$task->id}", ['option' => 1])->assertNotFound();
        $this->get("/kategorien/{$task->category_id}")->assertOk()->assertDontSee($task->title);
        $this->actingAs(User::factory()->admin()->create())->get("/aufgaben/{$task->id}")->assertOk();
    }

    public function test_example_content_is_displayed_and_solvable(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/kategorien')->assertOk()->assertSee('Koordinaten')->assertSee('0 von 2 gelöst');

        $solutions = [
            ['lat' => "N 51° 18,97'", 'lng' => "E 9° 23,60'"],
            ['lat' => 52 + 30.98 / 60, 'lng' => 13 + 22.66 / 60],
            ['value' => 1500],
            ['option' => 1],
            ['value' => 275],
        ];
        foreach (Task::orderBy('id')->get() as $index => $task) {
            $this->post("/aufgaben/{$task->id}", $solutions[$index]);
            $this->assertTrue(session('result')['correct'], $task->title);
        }

        $this->assertSame(70, $this->user->totalPoints());
    }
}
