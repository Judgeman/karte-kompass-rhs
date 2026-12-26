<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Support\BundledTasks;
use App\Support\TaskImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BundledTasksTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().'/aufgaben-test-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->folder);
        $this->app->bind(BundledTasks::class, fn ($app) => new BundledTasks($app->make(TaskImporter::class), $this->folder));
        $this->actingAs(User::factory()->admin()->create());
        $this->bundle(['Eins', 'Zwei']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    /** @param list<string> $titles */
    private function bundle(array $titles, string $category = 'Karte'): void
    {
        File::put("{$this->folder}/{$category}.json", json_encode(['category' => ['name' => $category], 'tasks' => array_map(fn ($title) => [
            'title' => $title, 'location' => 'Rotenburg', 'description' => 'Wie viel?', 'type' => 'number', 'points' => 10, 'penalty' => 1,
            'config' => ['value' => 5, 'tolerance' => 0], 'is_published' => $title !== 'Zwei',
        ], $titles)]));
    }

    public function test_new_tasks_are_offered_and_imported(): void
    {
        $this->get('/admin')->assertOk()->assertSee('2 neue Aufgaben verfügbar')->assertSee('Eins, Zwei (Entwurf)');
        $this->get('/admin/aktualisieren')->assertSee('2 neue Aufgaben verfügbar');

        $this->post('/admin/neue-aufgaben')->assertRedirect('/admin')
            ->assertSessionHas('status', '2 Aufgaben eingespielt. Entwürfe darunter: 1. Benutzer sehen sie erst, wenn du sie veröffentlichst.');
        $this->assertSame(['Eins', 'Zwei'], Task::orderBy('id')->pluck('title')->all());
        $this->get('/admin')->assertDontSee('verfügbar');
        $this->post('/admin/neue-aufgaben')->assertSessionHas('status', 'Es gibt keine neuen Aufgaben.');
    }

    public function test_deleted_and_renamed_tasks_are_not_offered_again(): void
    {
        $this->post('/admin/neue-aufgaben');
        Task::firstWhere('title', 'Eins')->delete();
        Task::firstWhere('title', 'Zwei')->update(['title' => 'Umbenannt']);
        Category::first()->update(['name' => 'Anders']);
        $this->bundle(['Eins', 'Zwei', 'Drei']);
        $this->bundle(['Eins'], 'Leer');

        $this->get('/admin')->assertSee('1 neue Aufgabe verfügbar');
        $this->post('/admin/neue-aufgaben')->assertSessionHas('status', '1 Aufgabe eingespielt.');
        $this->assertEqualsCanonicalizing(['Umbenannt', 'Drei'], Task::pluck('title')->all());
        $this->assertFalse(Category::where('name', 'Leer')->exists());
    }

    public function test_tasks_from_earlier_versions_count_as_known(): void
    {
        app(TaskImporter::class)->import("{$this->folder}/Karte.json");
        $this->get('/admin')->assertDontSee('verfügbar');
        Task::query()->delete();
        $this->get('/admin')->assertDontSee('verfügbar');
    }

    public function test_notice_can_be_dismissed(): void
    {
        $this->delete('/admin/neue-aufgaben')->assertRedirect('/admin');
        $this->get('/admin')->assertDontSee('2 neue Aufgaben');
        $this->assertSame(0, Task::count());
        $this->bundle(['Eins', 'Zwei', 'Drei']);
        $this->get('/admin')->assertSee('1 neue Aufgabe verfügbar');
    }

    public function test_faulty_file_imports_nothing(): void
    {
        File::put("{$this->folder}/Kaputt.json", '{"category":{"name":"Kaputt"},"tasks":[{"title":"Falsch","type":"number"}]}');
        $this->post('/admin/neue-aufgaben')->assertSessionHas('error');
        $this->assertSame(0, Task::count());
        $this->assertSame(0, Setting::count());
    }

    public function test_only_for_admins(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/admin/neue-aufgaben')->assertForbidden();
        $this->delete('/admin/neue-aufgaben')->assertForbidden();
        $this->get('/kategorien')->assertDontSee('verfügbar');
    }
}
