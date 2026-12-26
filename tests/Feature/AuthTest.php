<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        User::factory()->admin()->create(['email' => 'chef@example.com']);
    }

    private function register(array $overrides = []): TestResponse
    {
        return $this->post('/registrieren', [
            'name' => 'Kim', 'email' => 'kim@example.com',
            'password' => 'geheim-123', 'password_confirmation' => 'geheim-123',
            'is_admin' => 1, 'approved_at' => '2020-01-01',
            ...$overrides,
        ]);
    }

    public function test_code_works_exactly_once_and_gives_no_admin_rights(): void
    {
        $code = Invitation::create(['code' => Invitation::generateCode()])->code;

        $this->register(['code' => strtolower(str_replace('-', ' ', $code))])->assertRedirect('/kategorien');
        $kim = User::firstWhere('email', 'kim@example.com');
        $this->assertAuthenticatedAs($kim);
        $this->assertFalse($kim->is_admin);
        $this->assertTrue($kim->isApproved());
        $this->post('/abmelden');

        $this->register(['email' => 'zwei@example.com', 'code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'zwei@example.com']);
    }

    public function test_without_code_user_waits_for_approval(): void
    {
        $this->register()->assertRedirect('/anmelden');
        $this->assertGuest();
        $login = ['email' => 'kim@example.com', 'password' => 'geheim-123'];

        $this->post('/anmelden', $login)->assertSessionHasErrors(['email' => 'Dein Konto wartet noch auf die Freigabe durch einen Admin.']);
        // Ohne richtiges Passwort wird der Status nicht verraten
        $this->post('/anmelden', ['password' => 'falsch'] + $login)->assertSessionHasErrors(['email' => 'E-Mail-Adresse oder Passwort stimmt nicht.']);
        $this->assertGuest();

        User::firstWhere('email', 'kim@example.com')->forceFill(['approved_at' => now()])->save();
        $this->post('/anmelden', $login)->assertRedirect('/kategorien');
        $this->assertAuthenticated();
    }

    public function test_setup_runs_only_while_there_is_no_admin(): void
    {
        $account = ['name' => 'Chef', 'email' => 'neu@example.com', 'password' => 'geheim-123', 'password_confirmation' => 'geheim-123'];
        $this->get('/einrichtung')->assertNotFound();
        $this->post('/einrichtung', $account)->assertNotFound();

        User::query()->delete();
        $this->get('/')->assertRedirect('/einrichtung');
        $this->get('/registrieren')->assertRedirect('/einrichtung');
        $this->get('/einrichtung')->assertOk();
        $this->post('/einrichtung', $account)->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->assertTrue(User::sole()->is_admin);

        $this->post('/abmelden');
        $this->get('/einrichtung')->assertNotFound();
        $this->get('/')->assertOk();
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create();

        $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/anmelden', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/kategorien');
        $this->assertAuthenticatedAs($user);

        $this->post('/abmelden')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $ignored) {
            $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch']);
        }

        $this->post('/anmelden', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_version_is_shown_in_footer(): void
    {
        $this->get('/')->assertSee('Version '.config('app.version'));
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/kategorien')->assertRedirect('/anmelden');
        $this->get('/admin')->assertRedirect('/anmelden');
    }

    public function test_make_admin_command(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:make-admin', ['email' => $user->email])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);
        $this->artisan('app:make-admin', ['email' => 'niemand@example.com'])->assertFailed();
    }

    public function test_links_use_app_url_when_forced(): void
    {
        config(['app.url' => 'https://karte.example.com', 'app.force_url' => true]);
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('https://karte.example.com/anmelden', route('login'));
        $this->assertSame('https://karte.example.com/css/app.css', asset('css/app.css'));
    }

    public function test_a_whole_group_can_log_in_from_the_same_network(): void
    {
        User::factory()->admin()->create();

        foreach (range(1, 60) as $number) {
            $this->post('/anmelden', ['email' => "person{$number}@example.com", 'password' => 'falsch'])->assertRedirect();
        }
        $this->post('/anmelden', ['email' => 'person61@example.com', 'password' => 'falsch'])
            ->assertStatus(429)->assertSee('Warte eine Minute');
    }
}
