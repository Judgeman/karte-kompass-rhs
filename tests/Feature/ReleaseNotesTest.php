<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReleaseNotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_see_released_versions_only(): void
    {
        $this->get('/release-notes')->assertRedirect('/anmelden');

        $this->actingAs(User::factory()->create())->get('/release-notes')
            ->assertOk()
            ->assertSee('<h2>'.config('app.version').' (', false)
            ->assertDontSee('Unveröffentlicht');
    }

    public function test_current_version_is_the_newest_entry(): void
    {
        preg_match('/^## (\d\S*) \(\d{2}\.\d{2}\.\d{4}\)$/m', file_get_contents(base_path('CHANGELOG.md')), $match);

        $this->assertSame(config('app.version'), $match[1] ?? null, 'Version in config/app.php und CHANGELOG.md stimmen nicht überein.');
    }
}
