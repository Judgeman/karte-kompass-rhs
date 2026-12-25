<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DatabaseUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseUpdateTest extends TestCase
{
    use RefreshDatabase;

    private const LATEST = '2026_01_05_000000_add_location_to_tasks';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** Stand vor dem Update: Spalte und Eintrag der letzten Migration fehlen */
    private function outdate(): void
    {
        Schema::table('tasks', fn ($table) => $table->dropColumn('location'));
        DB::table('migrations')->where('migration', self::LATEST)->delete();
    }

    public function test_users_and_guests_see_a_notice_until_the_update(): void
    {
        User::factory()->admin()->create();
        $this->outdate();

        $this->get('/')->assertStatus(503)->assertSee('Gleich wieder da')->assertSee('Als Admin anmelden');
        $this->get('/anmelden')->assertOk();
        $this->actingAs($this->user)->get('/kategorien')->assertStatus(503)->assertDontSee('Als Admin anmelden');
        $this->get('/admin/aktualisieren')->assertForbidden();
        $this->post('/admin/aktualisieren')->assertForbidden();
        $this->assertSame([self::LATEST], app(DatabaseUpdate::class)->pending());
    }

    public function test_admin_updates_the_database(): void
    {
        $this->outdate();
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/kategorien')->assertRedirect('/admin/aktualisieren');
        $this->get('/admin/aktualisieren')->assertOk()->assertSee('<button class="button">Datenbank aktualisieren', false);
        $this->post('/admin/aktualisieren')->assertRedirect('/admin')->assertSessionHas('status');

        $this->assertTrue(Schema::hasColumn('tasks', 'location'));
        $this->get('/admin')->assertOk()->assertSee('Die Datenbank ist aktuell.');
        $this->get('/admin/aktualisieren')->assertSee('nichts zu tun')->assertDontSee('<button class="button">', false);
        $this->actingAs($this->user)->get('/kategorien')->assertOk();
    }

    public function test_setup_stays_available_without_an_admin(): void
    {
        $this->outdate();

        $this->get('/anmelden')->assertRedirect('/einrichtung');
        $this->get('/einrichtung')->assertOk();
    }

    public function test_simultaneous_update_does_nothing(): void
    {
        $this->outdate();
        Cache::lock('database-update', 60)->get();

        $this->assertNull(app(DatabaseUpdate::class)->run());
        $this->assertSame([self::LATEST], app(DatabaseUpdate::class)->pending());
    }

    public function test_failure_is_reported_and_can_be_repeated(): void
    {
        // Der Eintrag fehlt, die Spalte gibt es aber schon: Die Migration schlägt fehl
        DB::table('migrations')->where('migration', self::LATEST)->delete();
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/aktualisieren')->assertRedirect('/admin/aktualisieren')->assertSessionHas('error');

        $this->get('/admin/aktualisieren')->assertSee('Das hat nicht geklappt')->assertSee('Datenbank aktualisieren');
        Schema::table('tasks', fn ($table) => $table->dropColumn('location'));
        $this->post('/admin/aktualisieren')->assertRedirect('/admin');
    }
}
