<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ImportTasksTest extends TestCase
{
    use RefreshDatabase;

    private const TASK = [
        'title' => 'Maßstab', 'description' => 'Rechne', 'type' => 'number',
        'config' => ['value' => 500, 'tolerance' => 0, 'unit' => 'm'], 'points' => 10, 'penalty' => 2,
    ];

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->files);
        parent::tearDown();
    }

    private function file(string|array $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'aufgaben');
        file_put_contents($path, is_array($content) ? json_encode($content) : $content);

        return $this->files[] = $path;
    }

    public function test_repository_files_can_be_imported_repeatedly(): void
    {
        $files = glob(base_path('aufgaben/*.json'));

        $this->artisan('app:import-tasks', ['files' => $files])->assertSuccessful();
        $count = Task::count();
        $this->assertGreaterThan(0, $count);
        $this->assertSame(4, Category::count(), 'Die Dateien je Ort nutzen dieselben Kategorien');

        $this->artisan('app:import-tasks', ['files' => $files])->expectsOutputToContain('0 neu')->assertSuccessful();
        $this->assertSame($count, Task::count());
    }

    public function test_existing_content_is_kept_and_new_tasks_are_appended_as_drafts(): void
    {
        $category = Category::factory()->create(['name' => 'Karte', 'description' => 'Meine Beschreibung']);
        Task::factory()->for($category)->create(['title' => 'Maßstab', 'points' => 99, 'position' => 7]);

        $file = $this->file(['category' => ['name' => 'Karte', 'description' => 'Andere'], 'tasks' => [
            self::TASK, ['title' => 'Neu'] + self::TASK,
        ]]);
        $this->artisan('app:import-tasks', ['files' => [$file]])->expectsOutputToContain('1 neu, 1 schon vorhanden')->assertSuccessful();

        $this->assertSame('Meine Beschreibung', $category->refresh()->description);
        $this->assertSame(99, Task::firstWhere('title', 'Maßstab')->points);
        $new = Task::firstWhere('title', 'Neu');
        $this->assertSame(8, $new->position);
        $this->assertFalse($new->is_published);
    }

    #[DataProvider('invalidFiles')]
    public function test_invalid_file_imports_nothing(string|array $content, string $message): void
    {
        $this->artisan('app:import-tasks', ['files' => [$this->file($content)]])
            ->expectsOutputToContain($message)->assertFailed();

        $this->assertDatabaseCount('categories', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public static function invalidFiles(): array
    {
        $category = ['name' => 'Karte'];

        return [
            'kein JSON' => ['{"category":', 'Kein gültiges JSON'],
            'kein Objekt' => ['5', 'nichts eingespielt'],
            'keine Aufgaben' => [['category' => $category], 'nichts eingespielt'],
            'Aufgabe ist Text' => [['category' => $category, 'tasks' => ['x']], 'nichts eingespielt'],
            'zweite Aufgabe falsch' => [
                ['category' => $category, 'tasks' => [self::TASK, ['title' => 'Kaputt', 'penalty' => 11] + self::TASK]],
                'Aufgabe 2 „Kaputt“',
            ],
            'Typ unbekannt' => [['category' => $category, 'tasks' => [['type' => 'quiz'] + self::TASK]], 'Aufgabe 1 „Maßstab“'],
            'Typ ist Liste' => [['category' => $category, 'tasks' => [['type' => ['number']] + self::TASK]], 'nichts eingespielt'],
        ];
    }

    public function test_missing_file_does_not_stop_the_others(): void
    {
        $file = $this->file(['category' => ['name' => 'Karte'], 'tasks' => [self::TASK]]);

        $this->artisan('app:import-tasks', ['files' => ['/gibt/es/nicht.json', $file]])->assertFailed();

        $this->assertDatabaseCount('tasks', 1);
    }

    public function test_migration_gives_unchanged_scale_examples_a_map(): void
    {
        $this->artisan('app:import-tasks', ['files' => glob(base_path('aufgaben/*.json'))]);
        $tasks = Task::whereIn('title', ['Luftlinie zum Alheimer', 'Von Lispenhausen nach Bebra'])->orderBy('id')->get();
        $expected = $tasks->map->only('description', 'explanation', 'config')->all();
        $old = [
            'Auf einer Karte im Maßstab 1:50.000 misst du vom Rotenburger Schloss bis zum Gipfel des Alheimers 9,2 cm. Wie weit ist das in der Natur?',
            'Auf einer Karte im Maßstab 1:25.000 misst du vom Bahnhof Lispenhausen bis zum Bahnhof Bebra 12,8 cm. Wie weit ist das in der Natur?',
        ];
        $tasks->each(fn (Task $task, int $index) => $task->update(['description' => $old[$index], 'config' => ['value' => 1, 'tolerance' => 0, 'unit' => 'm']]));
        $own = $tasks[0]->replicate()->fill(['description' => 'Selbst geschrieben']);
        $own->save();

        (require database_path('migrations/2026_01_06_000000_add_maps_to_scale_examples.php'))->up();

        $this->assertEquals($expected, $tasks->map(fn (Task $task) => $task->refresh()->only('description', 'explanation', 'config'))->all());
        $this->assertSame('Selbst geschrieben', $own->refresh()->description);
        $this->assertFalse($own->showsMap());
    }
}
