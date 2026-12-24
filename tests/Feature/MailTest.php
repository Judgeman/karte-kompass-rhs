<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccountApproved;
use App\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        config(['app.url' => 'https://karte.example.com']);
    }

    public function test_password_can_be_reset_with_link_exactly_once(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        // Ein gefälschter Host darf nicht im Link landen
        $this->post('http://boese.example/passwort-vergessen', ['email' => $user->email])->assertSessionHas('status');

        $link = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user, &$link) {
            $link = $mail->toMail($user)->actionUrl;

            return true;
        });
        $this->assertStringStartsWith('https://karte.example.com/passwort-neu/', $link);
        $path = parse_url($link, PHP_URL_PATH);
        $this->get($path.'?'.parse_url($link, PHP_URL_QUERY))->assertOk()->assertSee($user->email);

        $input = ['token' => basename($path), 'email' => $user->email, 'password' => 'neu-geheim-1', 'password_confirmation' => 'neu-geheim-1'];
        $this->post('/passwort-neu', ['email' => $this->admin->email] + $input)->assertSessionHasErrors('email');
        $this->post('/passwort-neu', $input)->assertRedirect('/anmelden');
        $this->assertTrue(Hash::check('neu-geheim-1', $user->fresh()->password));

        $this->post('/passwort-neu', $input)->assertSessionHasErrors('email');
    }

    public function test_reset_request_does_not_reveal_accounts(): void
    {
        Notification::fake();

        $this->post('/passwort-vergessen', ['email' => 'niemand@example.com'])->assertSessionHasNoErrors();
        $unknown = session('status');
        $this->post('/passwort-vergessen', ['email' => $this->admin->email])->assertSessionHasNoErrors();

        $this->assertSame($unknown, session('status'));
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_approval_sends_one_mail(): void
    {
        Notification::fake();
        $user = User::factory()->pending()->create();
        $this->actingAs($this->admin);

        $this->post("/admin/benutzer/{$user->id}/freigabe");
        $this->post("/admin/benutzer/{$user->id}/freigabe");

        Notification::assertSentToTimes($user, AccountApproved::class, 1);
    }

    public function test_approval_works_without_mail_server(): void
    {
        $this->actingAs($this->admin);
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        $user = User::factory()->pending()->create();
        $this->post("/admin/benutzer/{$user->id}/freigabe")->assertRedirect();
        $this->assertTrue($user->fresh()->isApproved());
        $this->assertStringContainsString('konnte nicht verschickt werden', session('status'));

        config(['mail.default' => 'log']);
        $this->post('/admin/benutzer/'.User::factory()->pending()->create()->id.'/freigabe');
        $this->assertStringContainsString('nicht eingerichtet', session('status'));
    }
}
