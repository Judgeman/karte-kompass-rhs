<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    private function upload(string ...$contents)
    {
        return $this->post('/admin/import-export', ['files' => array_map(
            fn ($content) => UploadedFile::fake()->createWithContent('aufgaben.json', $content), $contents,
        )]);
    }

    private function snapshot(): array
    {
        return Category::with('tasks')->orderBy('name')->get()->map(fn ($category) => [
            $category->only('name', 'description', 'position'),
            $category->tasks->map->only('title', 'location', 'description', 'explanation', 'type', 'config', 'points', 'penalty', 'hint_cost', 'is_published', 'position')->all(),
        ])->all();
    }

    public function test_only_admins_have_access(): void
    {
        $category = Category::factory()->create();
        $this->actingAs(User::factory()->create());

        foreach (['', '/alle', "/{$category->id}"] as $path) {
            $this->get("/admin/import-export{$path}")->assertForbidden();
        }
        $this->upload('{}')->assertForbidden();
    }

    public function test_full_export_restores_everything(): void
    {
        $this->seed(DatabaseSeeder::class);
        Category::factory()->create(['name' => 'Leer', 'description' => null]);
        $before = $this->snapshot();
        $count = Task::count();
        $this->actingAs(User::factory()->admin()->create());

        $response = $this->get('/admin/import-export/alle')->assertOk()->assertDownload();
        Task::query()->delete();
        Category::query()->delete();

        $this->upload($response->streamedContent())->assertRedirect('/admin/import-export');

        $this->assertEquals($before, $this->snapshot());
        $this->get('/admin/import-export')->assertOk()->assertSee("{$count} Aufgaben neu angelegt");
    }

    public function test_single_category_export(): void
    {
        $this->seed(DatabaseSeeder::class);
        $category = Category::firstWhere('name', 'Im Gelände');
        $this->actingAs(User::factory()->admin()->create());

        $response = $this->get("/admin/import-export/{$category->id}")
            ->assertDownload('im-gelaende-'.now()->format('Y-m-d').'.json');

        $data = json_decode($response->streamedContent(), true);
        $this->assertSame('Im Gelände', $data['category']['name']);
        $this->assertSame($category->tasks->pluck('title')->all(), array_column($data['tasks'], 'title'));
    }

    public function test_upload_reports_each_file(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $good = file_get_contents(base_path('aufgaben/2-karte.json'));

        $this->upload("\xEF\xBB\xBF".$good, '{"category":');

        $this->get('/admin/import-export')->assertSee('3 Aufgaben neu angelegt')->assertSee('Kein gültiges JSON');
        $this->assertSame(3, Task::count());
    }

    public function test_error_in_second_category_imports_nothing(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $good = json_decode(file_get_contents(base_path('aufgaben/2-karte.json')), true);
        $bad = $good;
        $bad['category']['name'] = 'Zweite';
        $bad['tasks'][0]['points'] = 0;

        $this->upload(json_encode([$good, $bad]));

        $this->assertStringContainsString('Kategorie „Zweite“, Aufgabe 1', session('importResults')[0]['error']);
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_other_file_types_and_missing_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/import-export', ['files' => [UploadedFile::fake()->create('foto.png', 10)]])
            ->assertSessionHasErrors(['files.0' => 'Datei muss auf .json enden.']);
        $this->post('/admin/import-export', ['files' => [UploadedFile::fake()->create('gross.json', 501)]])
            ->assertSessionHasErrors(['files.0' => 'Datei darf höchstens 500 KB groß sein.']);
        $this->post('/admin/import-export')->assertSessionHasErrors('files');
    }
}
