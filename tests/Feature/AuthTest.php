<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_but_not_become_admin(): void
    {
        $this->post('/registrieren', [
            'name' => 'Kim', 'email' => 'kim@example.com',
            'password' => 'geheim-123', 'password_confirmation' => 'geheim-123',
            'is_admin' => 1,
        ])->assertRedirect('/kategorien');

        $this->assertAuthenticated();
        $this->assertFalse(User::sole()->is_admin);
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
}
