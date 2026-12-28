<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PracticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_practice_map_is_for_logged_in_users(): void
    {
        $this->get('/karte')->assertRedirect('/anmelden');

        $this->actingAs(User::factory()->create())->get('/karte')
            ->assertOk()
            ->assertSee('data-scale="25000"', false)
            ->assertSee('data-scale="50000"', false)
            ->assertSee('data-tool="flag"', false)
            ->assertSee('Mein Standort')
            ->assertSee('Karte folgt mir')
            ->assertSee('leaflet.js');
    }
}
