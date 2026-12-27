<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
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
            'title' => 'Neu', 'description' => 'Text', 'points' => 10, 'penalty' => 3, 'position' => 0, 'is_published' => 1,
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
        $this->get('/admin/benutzer')->assertForbidden();
        $this->post('/admin/codes', ['count' => 1])->assertForbidden();
        $pending = User::factory()->pending()->create();
        $this->post("/admin/benutzer/{$pending->id}/freigabe")->assertForbidden();
        $this->assertFalse($pending->fresh()->isApproved());
    }

    public function test_approve_and_reject_requests(): void
    {
        [$yes, $no] = User::factory()->pending()->count(2)->create();
        $member = User::factory()->create();
        $this->admin();

        $this->get('/admin')->assertSee('2 Personen warten');
        $this->get('/admin/benutzer')->assertOk()->assertSee($yes->email);
        $this->post("/admin/benutzer/{$yes->id}/freigabe");
        $this->assertTrue($yes->fresh()->isApproved());
        $this->delete("/admin/benutzer/{$no->id}");
        $this->assertModelMissing($no);
        $this->delete("/admin/benutzer/{$member->id}")->assertNotFound();
        $this->assertModelExists($member);
    }

    public function test_reset_progress_after_confirmation(): void
    {
        $task = Task::factory()->create();
        [$user, $other] = User::factory()->count(2)->create();
        foreach ([$user, $other] as $member) {
            $member->attempts()->create(['task_id' => $task->id, 'answer' => ['option' => 0], 'is_correct' => false]);
            $member->solutions()->create(['task_id' => $task->id, 'points' => 7]);
            $member->hintUses()->create(['task_id' => $task->id, 'points' => 2]);
        }
        $confirm = "/admin/benutzer/{$user->id}/zuruecksetzen";
        $reset = "/admin/benutzer/{$user->id}/fortschritt";

        $this->actingAs($other)->get($confirm)->assertForbidden();
        $this->delete($reset, ['confirmed' => 1])->assertForbidden();

        $this->admin()->get('/admin/benutzer')->assertSee($confirm);
        $this->get($confirm)->assertOk()->assertSee('Punkte: 7')->assertSee($user->email);
        $this->from($confirm)->delete($reset)->assertRedirect($confirm)->assertSessionHasErrors('confirmed');
        $this->assertSame(7, $user->totalPoints());

        $this->delete($reset, ['confirmed' => 1])->assertRedirect('/admin/benutzer')->assertSessionHasNoErrors();
        $this->assertFalse($user->hasProgress());
        $this->assertSame($task->points, $task->availablePoints($user));
        $this->assertModelExists($user);
        $this->assertSame([7, 1, 1], [$other->totalPoints(), $other->attempts()->count(), $other->hintUses()->count()]);
        $this->get('/admin/benutzer')->assertDontSee($confirm);
        $this->get($confirm)->assertSee('nichts zurückzusetzen');
    }

    public function test_qr_code_of_an_unused_code(): void
    {
        $code = Invitation::create(['code' => 'ABCDE-23456', 'note' => 'Lehrgang']);
        $this->admin()->get('/admin/benutzer')->assertSee("/admin/codes/{$code->id}", false);
        $this->get("/admin/codes/{$code->id}")->assertOk()->assertSee('<svg', false)->assertSee('/registrieren?code=ABCDE-23456', false)->assertSee('Lehrgang');

        $code->update(['used_at' => now()]);
        $this->get("/admin/codes/{$code->id}")->assertNotFound();
        $this->actingAs(User::factory()->create())->get("/admin/codes/{$code->id}")->assertForbidden();
    }

    public function test_print_sheet_shows_open_codes(): void
    {
        $this->admin()->get('/admin/codes/druck')->assertOk()->assertSee('keine offenen Codes');
        foreach (range(1, 9) as $i) {
            Invitation::create(['code' => "AAAAA-2222{$i}", 'note' => $i === 9 ? 'Frühjahr' : 'Herbst']);
        }
        Invitation::create(['code' => 'BBBBB-22222', 'note' => 'Herbst', 'used_at' => now()]);

        $page = $this->get('/admin/codes/druck')->assertOk()->assertSee('9 Kärtchen auf 2 Seiten')->assertDontSee('BBBBB-22222');
        $this->assertSame(9, substr_count($page->getContent(), '<svg'));
        $this->assertSame(2, substr_count($page->getContent(), 'class="sheet"'));
        $this->get('/admin/codes/druck?notiz=Frühjahr')->assertSee('1 Kärtchen auf 1 Seite')->assertSee('AAAAA-22229')->assertDontSee('AAAAA-22221');
        $this->actingAs(User::factory()->create())->get('/admin/codes/druck')->assertForbidden();
    }

    public function test_create_and_delete_codes(): void
    {
        $this->admin()->post('/admin/codes', ['count' => 3, 'note' => 'Lehrgang']);
        $this->assertSame(3, Invitation::where('note', 'Lehrgang')->count());

        $code = Invitation::first();
        $this->get('/admin/benutzer')->assertSee($code->code);
        $this->delete("/admin/codes/{$code->id}");
        $this->assertModelMissing($code);
    }

    public function test_correcting_a_solution_forgives_failed_attempts(): void
    {
        $task = Task::factory()->create(['penalty' => 3]);
        $user = User::factory()->create();
        $this->actingAs($user)->post("/aufgaben/{$task->id}", ['option' => 0]);
        $input = $this->taskInput(['config' => $task->config]);

        $this->admin()->put("/admin/aufgaben/{$task->id}", ['title' => 'Umbenannt'] + $input)->assertSessionHasNoErrors();
        $this->assertSame(7, $task->fresh()->availablePoints($user));

        $input['config']['correct'] = 0;
        $this->put("/admin/aufgaben/{$task->id}", $input)->assertSessionHasNoErrors();
        $this->assertSame(10, $task->fresh()->availablePoints($user));
    }

    public function test_manage_categories(): void
    {
        $this->admin();
        $this->get('/admin/aufgaben/create')->assertRedirect('/admin/kategorien/create');

        $this->get('/admin/kategorien/create')->assertOk()->assertSee('value="compass"', false);
        $this->post('/admin/kategorien', ['name' => 'Karte', 'position' => 1, 'picture' => 'admin.users'])->assertSessionHasErrors('picture');
        $this->post('/admin/kategorien', ['name' => 'Karte', 'position' => 1, 'picture' => 'map'])->assertRedirect('/admin');
        $category = Category::sole();
        $this->get("/admin/kategorien/{$category->id}/edit")->assertOk();
        $this->put("/admin/kategorien/{$category->id}", ['name' => 'Kartenkunde', 'position' => 1, 'picture' => 'compass']);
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
            'grid' => 'utmref', 'from_lat' => 51, 'from_lng' => 9, 'to_lat' => 51, 'to_lng' => 9, 'tolerance' => 5,
        ]]))->assertSessionHasErrors('config.to_lat');
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_number_task_with_map_and_ruler(): void
    {
        $this->admin();
        $map = ['value' => 500, 'tolerance' => 50, 'unit' => 'm', 'show_map' => '1', 'grid' => 'utmref', 'scale' => 25000,
            'from_lat' => 51, 'from_lng' => 9, 'to_lat' => 51.0045, 'to_lng' => 9];
        $store = fn (array $config) => $this->post('/admin/aufgaben', $this->taskInput(['type' => 'number', 'config' => $config]));

        $store(['scale' => 30000] + $map)->assertSessionHasErrors('config.scale');
        $store(['to_lat' => 51] + $map)->assertSessionHasErrors('config.to_lat');
        $store($map)->assertSessionHasNoErrors();
        $task = Task::sole();
        $this->assertTrue($task->showsMap());
        $this->get("/aufgaben/{$task->id}")->assertOk()->assertSee('data-task-map="number"', false)->assertSee('1:25.000');
        $this->get("/admin/aufgaben/{$task->id}/edit")->assertOk();

        // Ohne Haken bleibt von der Karte nichts übrig
        $this->put("/admin/aufgaben/{$task->id}", $this->taskInput(['type' => 'number', 'config' => array_diff_key($map, ['show_map' => 0])]))->assertSessionHasNoErrors();
        $this->assertSame(['value' => 500, 'tolerance' => 50, 'unit' => 'm'], $task->refresh()->config);
        $this->get("/aufgaben/{$task->id}")->assertOk()->assertDontSee('data-task-map', false);
    }

    public function test_ranking_shows_points_and_badges(): void
    {
        $this->admin()->get('/admin/benutzer')->assertSee('Noch hat niemand Punkte gesammelt');

        foreach (['Anna' => [60], 'Bela' => [100, 5], 'Cem' => [60], 'Dana' => [40], 'Eva' => [], 'Finn' => [0]] as $name => $solutions) {
            $user = User::factory()->create(['name' => $name]);
            foreach ($solutions as $points) {
                $user->solutions()->create(['task_id' => Task::factory()->create()->id, 'points' => $points]);
            }
        }

        $response = $this->get('/admin/benutzer')->assertOk()
            ->assertSee('2 von 10 Abzeichen: Krone des Landgrafen, Schwindelfrei')
            ->assertSee('0 von 10 Abzeichen')->assertDontSee('Lindenzweig');
        $this->assertSame(
            [[1, 'Bela', 105], [2, 'Anna', 60], [2, 'Cem', 60], [4, 'Dana', 40]],
            $response->viewData('ranking')->map(fn (array $row) => [$row['rank'], $row['user']->name, $row['points']])->values()->all(),
        );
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
