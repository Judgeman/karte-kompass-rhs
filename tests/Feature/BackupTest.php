<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Backups;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Braucht eine echte Datenbankdatei, die Tests laufen sonst im Arbeitsspeicher. */
class BackupTest extends TestCase
{
    private string $temp;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temp = sys_get_temp_dir().'/backup-test-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists("{$this->temp}/storage/app/private/folien");
        $this->app->useStoragePath("{$this->temp}/storage");
        touch("{$this->temp}/test.sqlite");
        config(['database.connections.sqlite.database' => "{$this->temp}/test.sqlite", 'filesystems.disks.local.root' => "{$this->temp}/storage/app/private"]);
        DB::purge();
        Artisan::call('migrate', ['--force' => true]);
        $this->admin = User::factory()->admin()->create(['name' => 'Vorher', 'password' => 'richtig-123']);
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        DB::purge();
        File::deleteDirectory($this->temp);
        parent::tearDown();
    }

    private function image(string $name): string
    {
        return "{$this->temp}/storage/app/private/folien/{$name}";
    }

    public function test_back_up_and_restore(): void
    {
        File::put($this->image('abc123.png'), 'Bild');
        $this->post('/admin/sicherungen')->assertRedirect('/admin/aktualisieren')->assertSessionHas('status');
        $name = app(Backups::class)->all()[0]['name'];
        $this->get('/admin/aktualisieren')->assertSee('Von Hand')->assertSee($name);
        $this->get("/admin/sicherungen/{$name}")->assertDownload($name);

        $this->admin->update(['name' => 'Nachher']);
        User::factory()->create();
        File::delete($this->image('abc123.png'));
        File::put($this->image('def456.png'), 'Neuer');

        $url = "/admin/sicherungen/{$name}/wiederherstellen";
        $this->get($url)->assertOk()->assertSee('Dein Passwort');
        $this->from($url)->post($url, ['password' => 'falsch'])->assertRedirect($url)->assertSessionHasErrors('password');
        $this->assertSame(2, User::count());

        $this->post($url, ['password' => 'richtig-123'])->assertRedirect('/anmelden')->assertSessionHas('status');
        $this->assertGuest();
        $this->assertSame(['Vorher'], User::pluck('name')->all());
        $this->assertSame('Bild', File::get($this->image('abc123.png')));
        $this->assertSame('Neuer', File::get($this->image('def456.png')));
        $this->assertSame([true, false], array_column(app(Backups::class)->all(), 'automatic'));
        $this->assertSame([], File::glob("{$this->temp}/storage/app/backups/teil-*"));
    }

    public function test_unusable_backups_change_nothing(): void
    {
        $backups = app(Backups::class);
        DB::table('migrations')->insert(['migration' => '2099_01_01_000000_zukunft', 'batch' => 9]);
        $newer = basename($backups->create());
        DB::table('migrations')->where('batch', 9)->delete();
        File::put("{$this->temp}/storage/app/backups/sicherung-2026-01-01-000000.zip", 'kaputt');
        File::put("{$this->temp}/storage/app/backups/datenbank-2026-01-01-000000.sqlite", 'kaputt');

        foreach ([$newer => 'neueren Version', 'sicherung-2026-01-01-000000.zip' => 'beschädigt', 'datenbank-2026-01-01-000000.sqlite' => 'beschädigt'] as $name => $message) {
            $this->post("/admin/sicherungen/{$name}/wiederherstellen", ['password' => 'richtig-123'])->assertRedirect('/admin/aktualisieren');
            $this->assertStringContainsString($message, session('error'));
        }
        $this->assertSame(['Vorher'], User::pluck('name')->all());
    }

    public function test_only_backups_are_reachable_and_old_automatic_ones_are_removed(): void
    {
        $this->get('/admin/sicherungen/test.sqlite')->assertNotFound();
        $this->get('/admin/sicherungen/..%2F..%2F.env')->assertNotFound();
        $this->delete('/admin/sicherungen/sicherung-2020-01-01-000000.zip')->assertNotFound();

        $manual = basename(app(Backups::class)->create());
        for ($i = 0; $i < 12; $i++) {
            app(Backups::class)->create(automatic: true);
        }
        $this->assertCount(11, app(Backups::class)->all());
        $this->delete("/admin/sicherungen/{$manual}")->assertRedirect('/admin/aktualisieren');
        $this->assertCount(10, app(Backups::class)->all());

        $this->actingAs(User::factory()->create())->get("/admin/sicherungen/{$manual}")->assertForbidden();
    }
}
