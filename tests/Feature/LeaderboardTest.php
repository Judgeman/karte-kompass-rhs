<?php

namespace Tests\Feature;

use App\Models\Leaderboard;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name, int $points): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->solutions()->create(['task_id' => Task::factory()->create()->id, 'points' => $points]);

        return $user;
    }

    public function test_link_shows_only_chosen_people(): void
    {
        [$anna, $bela, $cem] = [$this->user('Anna', 20), $this->user('Bela', 777), $this->user('Cem', 110)];
        $dana = User::factory()->create(['name' => 'Dana']);
        User::factory()->create(['approved_at' => null]);

        $this->actingAs(User::factory()->admin()->create())->post('/admin/bestenlisten', [
            'title' => 'Lehrgang', 'users' => [$anna->id, $cem->id, $dana->id], 'is_active' => 1,
        ])->assertRedirect('/admin/bestenlisten')->assertSessionHasNoErrors();
        $list = Leaderboard::sole();
        $this->get('/admin/bestenlisten')->assertSee($list->link());
        auth()->logout();

        $this->get($list->link())->assertOk()->assertHeader('X-Robots-Tag')
            ->assertSeeInOrder(['Lehrgang', 'Cem', '110 Punkte', '2 Abzeichen', 'Anna', '20 Punkte', '0 Abzeichen', 'Dana', '0 Punkte'])
            ->assertDontSee('Krone des Landgrafen')->assertDontSee('Bela')->assertDontSee('777')->assertDontSee($anna->email)->assertDontSee('insgesamt');

        $list->update(['shows_overall' => true]);
        // Fünf freigegebene Konten samt Admin
        $this->get($list->link())->assertSeeInOrder(['Cem', 'Platz 2 von 5', 'Anna', 'Platz 3 von 5', 'Dana', 'Platz 4 von 5'])
            ->assertDontSee('Bela')->assertDontSee('777');

        $list->update(['is_active' => false]);
        $this->get($list->link())->assertNotFound();
        $this->get('/bestenliste/'.$list->id)->assertNotFound();
    }

    public function test_flags_show_the_first_three_at_their_height(): void
    {
        $users = [$this->user('Anna', 71), $this->user('Bela', 5000), $this->user('Cem', 71), $this->user('Dana', 10), $this->user('Eva', 0)];
        $list = Leaderboard::create(['title' => 'Lehrgang', 'is_active' => true]);
        $list->users()->attach([$users[3]->id, $users[4]->id]);

        $flags = function () use ($list) {
            preg_match_all('#<b>(\d+)</b><span>(\w+)</span><small>(\d+) m</small>#', $this->get($list->link())->assertOk()->getContent(), $found, PREG_SET_ORDER);

            return array_map(fn (array $match) => array_slice($match, 1), $found);
        };
        $this->assertSame([['1', 'Dana', '195']], $flags());

        $list->users()->sync(array_column($users, 'id'));
        $this->assertSame([['1', 'Bela', '950'], ['2', 'Anna', '256'], ['2', 'Cem', '256']], $flags());

        $list->users()->sync([$users[4]->id]);
        $this->get($list->link())->assertSee('Eva')->assertDontSee('panorama');
    }

    public function test_list_can_require_login(): void
    {
        User::factory()->admin()->create();
        $anna = $this->user('Anna', 20);
        $list = Leaderboard::create(['title' => 'Lehrgang', 'is_active' => true, 'requires_login' => true]);
        $list->users()->attach($anna);

        $this->get($list->link())->assertRedirect('/anmelden');
        $this->get('/anmelden')->assertSee('Melde dich an')->assertDontSee('Lehrgang')->assertDontSee('Anna');
        $this->post('/anmelden', ['email' => $anna->email, 'password' => 'password'])->assertRedirect($list->link());
        $this->get($list->link())->assertOk()->assertSee('Anna');

        $list->update(['is_active' => false]);
        $this->get($list->link())->assertNotFound();
    }

    public function test_admin_edits_and_deletes_lists(): void
    {
        [$anna, $bela] = [$this->user('Anna', 20), $this->user('Bela', 20)];
        $waiting = User::factory()->create(['approved_at' => null]);
        $list = Leaderboard::create(['title' => 'Alt', 'is_active' => true]);
        $list->users()->attach($anna);
        $path = "/admin/bestenlisten/{$list->id}";

        $this->actingAs($anna)->get('/admin/bestenlisten')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get("{$path}/edit")->assertOk()->assertSee('Bela');
        $this->put($path, ['title' => 'Neu'])->assertSessionHasErrors('users');
        $this->put($path, ['title' => 'Neu', 'users' => [$waiting->id]])->assertSessionHasErrors('users.0');
        $this->put($path, ['title' => 'Neu', 'users' => [$bela->id], 'requires_login' => 1, 'shows_overall' => 1])->assertSessionHasNoErrors();

        $changed = $list->fresh();
        $this->assertSame(['Neu', false, true, true, $list->token], [$changed->title, $changed->is_active, $changed->requires_login, $changed->shows_overall, $changed->token]);
        $this->assertSame([$bela->id], $changed->users()->pluck('users.id')->all());

        $this->delete($path)->assertRedirect('/admin/bestenlisten');
        $this->get($list->link())->assertNotFound();
        $this->assertDatabaseEmpty('leaderboard_user');
    }
}
