<?php

namespace Tests\Feature;

use App\Enums\TaskType;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use App\Support\Utmref;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SolveTaskTest extends TestCase
{
    use RefreshDatabase;

    private const POINT = ['lat' => 51.3, 'lng' => 9.4, 'tolerance' => 100, 'view_lat' => 51.31, 'view_lng' => 9.41, 'view_zoom' => 13];

    private const UTMREF = ['grid' => 'utmref', 'lat' => 51.31619, 'lng' => 9.39339, 'tolerance' => 50, 'view_lat' => 51.31, 'view_lng' => 9.41, 'view_zoom' => 13];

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
            'UTMREF richtig' => [TaskType::Coordinates, self::UTMREF, ['utmref' => '32U NB 2741 8506'], true],
            'UTMREF ohne Zonenfeld und Leerzeichen' => [TaskType::Coordinates, self::UTMREF, ['utmref' => 'nb27418506'], true],
            'UTMREF grob, aber im richtigen Quadrat' => [TaskType::Coordinates, self::UTMREF, ['utmref' => 'NB 274 850'], true],
            'UTMREF falsch' => [TaskType::Coordinates, self::UTMREF, ['utmref' => '32U NB 2841 8506'], false],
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
        $this->assertStringContainsString('nur einmal', session('result')['message']);
    }

    public function test_failed_attempts_reduce_the_points(): void
    {
        $task = Task::factory()->create(['penalty' => 4, 'config' => ['options' => ['A', 'B', 'C', 'D'], 'correct' => 3]]);
        $answer = fn (int $option) => $this->post("/aufgaben/{$task->id}", ['option' => $option]);

        $answer(0);
        $this->assertStringContainsString('kostet 4 Punkte, möglich sind noch 6', session('result')['message']);
        $answer(0);
        $this->assertSame(6, $task->availablePoints($this->user), 'Dieselbe falsche Antwort kostet nur einmal');
        $this->get("/aufgaben/{$task->id}")->assertSee('noch 6 von 10 Punkten möglich');
        $answer(1);
        $answer(3);
        $this->assertSame(2, $this->user->totalPoints());

        $answer(2);
        $this->assertSame(2, $this->user->totalPoints(), 'Nach dem Lösen kostet nichts mehr');
    }

    public function test_points_never_become_negative(): void
    {
        $task = Task::factory()->create(['penalty' => 10, 'config' => ['options' => ['A', 'B', 'C'], 'correct' => 2]]);

        foreach ([0, 1, 2] as $option) {
            $this->post("/aufgaben/{$task->id}", ['option' => $option]);
        }

        $this->assertTrue(session('result')['correct']);
        $this->assertSame(0, $this->user->totalPoints());
    }

    public function test_unreadable_or_coarse_utmref_is_rejected_without_penalty(): void
    {
        $task = Task::factory()->create(['type' => TaskType::Coordinates, 'config' => self::UTMREF]);

        $this->post("/aufgaben/{$task->id}", ['utmref' => '32U NB 27 85'])
            ->assertSessionHasErrors(['utmref' => 'Das ist zu ungenau. Gib je 3 Ziffern für Ost- und Nordwert an.']);
        $this->post("/aufgaben/{$task->id}", ['utmref' => '32U NB 274 85'])->assertSessionHasErrors('utmref');
        $this->assertDatabaseCount('attempts', 0);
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
        $this->get('/kategorien')->assertOk()->assertSee('Koordinaten')->assertSee('0 von 18 gelöst');

        $position = fn (string $utmref) => array_intersect_key(Utmref::parse($utmref, ''), ['lat' => 0, 'lng' => 0]);
        $solutions = [
            ['utmref' => '32U NB 5114 4954'],
            $position('32U NB 5110 4967'),
            ['utmref' => '32U NB 513 541'],
            $position('32U NB 560 466'),
            ['utmref' => '32U NB 5116 4977'],
            $position('32U NB 5217 5048'),
            ['utmref' => '32U NB 5181 5057'],
            $position('32U NB 5231 5083'),
            ['value' => 4600],
            ['value' => 293],
            ['option' => 1],
            ['option' => 2],
            ['value' => 1250],
            ['value' => 400],
            ['value' => 3],
            ['value' => 125],
            ['value' => 96],
            ['value' => 132],
            ['value' => 348],
            // Lispenhausen
            ['utmref' => '32U NB 5397 4906'],
            $position('32U NB 5383 4899'),
            ['utmref' => '32U NB 5334 4868'],
            $position('32U NB 5398 4867'),
            ['value' => 3200],
            $position('32U NB 5327 4889'),
            ['value' => 730],
            ['value' => 282],
            ['value' => 335],
            ['value' => 260],
            // Bebra
            ['utmref' => '32U NB 5640 4620'],
            $position('32U NB 5549 4691'),
            ['value' => 18.8],
            ['value' => 19],
            // Ronshausen
            ['utmref' => '32U NB 620 445'],
            $position('32U NB 6038 4448'),
            ['value' => 154],
            ['value' => 81],
            // Bad Hersfeld
            ['utmref' => '32U NB 4946 3523'],
            $position('32U NB 4839 3491'),
            ['value' => 186],
            ['value' => 251],
        ];
        // Es sind mehr Aufgaben, als pro Minute Antworten erlaubt sind
        $this->withoutMiddleware(ThrottleRequests::class);
        foreach (Task::where('is_published', true)->orderBy('id')->get() as $index => $task) {
            $this->post("/aufgaben/{$task->id}", $solutions[$index]);
            $this->assertTrue(session('result')['correct'], $task->title);
        }

        $this->assertSame((int) Task::where('is_published', true)->sum('points'), $this->user->totalPoints());

        // Erneutes Ausführen legt nichts doppelt an
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(count($solutions), Task::where('is_published', true)->count());
    }

    public function test_success_shows_height_and_new_peak(): void
    {
        $this->actingAs(User::factory()->create());
        $category = Category::factory()->create();
        [$first, $second] = Task::factory()->for($category)->count(2)
            ->sequence(['points' => 70, 'position' => 1], ['points' => 10, 'position' => 2, 'title' => 'Danach'])
            ->create(['type' => 'number', 'config' => ['value' => 5, 'tolerance' => 0, 'unit' => null]]);

        $this->get('/kategorien')->assertSee('185 m')->assertSee('noch 71 Höhenmeter');
        $this->get("/aufgaben/{$first->id}")->assertSee('Station 1 von 2')->assertDontSee('data-celebrate', false);

        $this->followingRedirects()->post("/aufgaben/{$first->id}", ['value' => 5])
            ->assertSee('data-celebrate="solved"', false)->assertSee('auf 255 m Höhe')->assertDontSee('Gipfel erreicht');
        $this->get('/kategorien')->assertSee('Weiter: Danach');
        $this->followingRedirects()->post("/aufgaben/{$second->id}", ['value' => 5])
            ->assertSee('data-celebrate="peak"', false)->assertSee('Gipfel erreicht')->assertSee('Emanuelsberg');

        // Noch einmal richtig zu antworten, wird nicht wieder gefeiert
        $this->followingRedirects()->post("/aufgaben/{$second->id}", ['value' => 5])->assertSee('schon gelöst')->assertDontSee('data-celebrate', false);
    }

    public function test_every_category_picture_can_be_shown(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (array_keys(Category::PICTURES) as $picture) {
            Task::factory()->for(Category::factory()->create(['picture' => $picture]))->create();
        }

        $html = $this->get('/kategorien')->assertOk()->getContent();
        $this->assertSame(count(Category::PICTURES), preg_match_all('/<div class="picture">\s*<svg/', $html));
    }
}
