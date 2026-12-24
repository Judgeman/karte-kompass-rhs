<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccessRequested;
use App\Support\Mailing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = [
        'host' => 'smtp.example.com', 'port' => 587, 'encryption' => 'starttls',
        'username' => 'karte', 'password' => 'sehr-geheim',
        'from_address' => 'karte@example.com', 'from_name' => 'Karte',
    ];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        config(['mail.default' => 'log']);
    }

    private function saveSettings(array $overrides = [])
    {
        return $this->actingAs($this->admin)->put('/admin/email', $overrides + self::INPUT);
    }

    public function test_only_admins_have_access(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/email')->assertForbidden();
        $this->put('/admin/email', self::INPUT)->assertForbidden();
        $this->post('/admin/email/test')->assertForbidden();
        $this->delete('/admin/email')->assertForbidden();
        $this->assertNull(Mailing::settings());
    }

    public function test_password_is_encrypted_and_never_shown(): void
    {
        $this->saveSettings()->assertSessionHasNoErrors();

        $this->assertSame('sehr-geheim', Mailing::settings()['password']);
        $this->assertStringNotContainsString('sehr-geheim', DB::table('settings')->value('value'));
        $this->get('/admin/email')->assertOk()->assertSee('smtp.example.com')->assertDontSee('sehr-geheim');

        // Auch nach einem Eingabefehler nicht
        $this->from('/admin/email')->followingRedirects()->put('/admin/email', ['port' => 0] + self::INPUT)
            ->assertSee('Port muss zwischen')->assertDontSee('sehr-geheim');
    }

    public function test_empty_password_is_kept_only_for_same_server_and_user(): void
    {
        $this->saveSettings(['password' => ''])->assertSessionHasErrors('password');
        $this->saveSettings();

        $this->saveSettings(['password' => '', 'port' => 25])->assertSessionHasNoErrors();
        $this->assertSame('sehr-geheim', Mailing::settings()['password']);
        $this->assertSame(25, Mailing::settings()['port']);

        $this->saveSettings(['password' => '', 'host' => 'boese.example'])->assertSessionHasErrors('password');
        $this->saveSettings(['password' => '', 'username' => 'andere'])->assertSessionHasErrors('password');
        $this->assertSame('smtp.example.com', Mailing::settings()['host']);

        $this->saveSettings(['username' => ''])->assertSessionHasNoErrors();
        $this->assertNull(Mailing::settings()['password']);
    }

    public function test_settings_take_precedence_until_deleted(): void
    {
        $this->assertFalse(Mailing::isConfigured());
        $this->saveSettings(['encryption' => 'smtps', 'port' => 465]);
        $this->assertTrue(Mailing::isConfigured());

        Mailing::send(fn () => null);
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('karte@example.com', config('mail.from.address'));

        $this->delete('/admin/email');
        $this->assertNull(Mailing::settings());
    }

    public function test_failed_test_mail_shows_reason(): void
    {
        $this->saveSettings(['host' => '127.0.0.1', 'port' => 1]);

        $this->post('/admin/email/test')->assertRedirect('/admin/email')->assertSessionHas('error');
        $this->assertStringContainsString('127.0.0.1:1', session('error'));
        $this->assertStringNotContainsString('sehr-geheim', session('error'));
    }

    public function test_changed_app_key_does_not_break_the_site(): void
    {
        $this->saveSettings();
        DB::table('settings')->update(['value' => 'unlesbar']);

        $this->get('/admin/email')->assertOk()->assertSee('noch nicht eingerichtet');
        $this->saveSettings()->assertSessionHasNoErrors();
        $this->assertSame('sehr-geheim', Mailing::settings()['password']);
    }

    private function requestAccess(string $email, string $name = 'Kim'): void
    {
        $this->post('/registrieren', [
            'name' => $name, 'email' => $email, 'password' => 'geheim-123', 'password_confirmation' => 'geheim-123',
        ])->assertRedirect('/anmelden');
    }

    public function test_all_admins_are_told_about_requests(): void
    {
        Notification::fake();
        $second = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->requestAccess('ohne@example.com');
        Notification::assertNothingSent();

        Mailing::save(self::INPUT);
        $this->requestAccess('kim@example.com');
        Notification::assertSentTo([$this->admin, $second], AccessRequested::class);
        Notification::assertNotSentTo($member, AccessRequested::class);
    }

    public function test_admin_mails_are_limited_per_hour(): void
    {
        Notification::fake();
        Mailing::save(self::INPUT);
        $this->withoutMiddleware(ThrottleRequests::class);

        foreach (range(1, 12) as $i) {
            $this->requestAccess("kim{$i}@example.com");
        }

        Notification::assertSentToTimes($this->admin, AccessRequested::class, 10);
        $this->assertSame(12, User::whereNull('approved_at')->count());
    }

    public function test_names_cannot_inject_links_into_admin_mail(): void
    {
        $line = (new AccessRequested("[Hier klicken](https://boese.example) O'Neil-Müller"))->toMail($this->admin)->introLines[0];

        $this->assertStringStartsWith("Hier klicken https boese example O'Neil-Müller möchte Zugang", $line);
    }
}
