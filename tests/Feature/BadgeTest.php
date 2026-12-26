<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Support\Ascent;
use App\Support\Badges;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BadgeTest extends TestCase
{
    use RefreshDatabase;

    private function task(int $points): Task
    {
        return Task::factory()->create(['points' => $points]);
    }

    public function test_every_peak_has_its_own_badge(): void
    {
        $this->assertSame(array_keys(Ascent::PEAKS), array_keys(Badges::ALL));
        foreach (['picture', 'title', 'story'] as $field) {
            $this->assertCount(count(Badges::ALL), array_unique(array_column(Badges::ALL, $field)));
        }
        foreach (array_keys(Badges::ALL) as $peak) {
            $this->blade('<x-badge :peak="$peak" />', ['peak' => $peak])->assertSee(Ascent::PEAKS[$peak].' m')->assertSee(Badges::ALL[$peak]['title']);
        }
    }

    public function test_missing_badges_stay_secret(): void
    {
        $locked = (string) $this->blade('<x-badge peak="Alheimer" :reached="false" />');
        $this->assertStringContainsString('badge-question', $locked);
        $this->assertStringNotContainsString('Turmsteiger', $locked);

        $picture = fn (string $svg) => preg_replace(['/badge-\w{8}/', '/\d+ m\b/'], '', $svg);
        $this->assertSame($picture($locked), $picture((string) $this->blade('<x-badge peak="Wasserkuppe" :reached="false" />')));
    }

    public function test_page_shows_reached_badges_with_date(): void
    {
        $user = User::factory()->create();
        $this->get('/abzeichen')->assertRedirect('/anmelden');
        $this->actingAs($user)->get('/abzeichen')->assertOk()->assertSee('Du hast 0 von 10')->assertSee('Noch 71 Höhenmeter')->assertDontSee('Krone des Landgrafen');

        foreach (['2026-05-01' => 50, '2026-05-02' => 30, '2026-05-03' => 30] as $day => $points) {
            $user->solutions()->create(['task_id' => $this->task($points)->id, 'points' => $points])->forceFill(['created_at' => "{$day} 12:00"])->save();
        }
        $this->get('/abzeichen')->assertSee('Du hast 2 von 10')->assertSeeInOrder(['Krone des Landgrafen', 'erreicht am 02.05.2026', 'Schwindelfrei', 'erreicht am 03.05.2026', 'Sahlberg', 'Noch 22 Höhenmeter'])
            ->assertDontSee('Lindenzweig');

        $user->resetProgress();
        $this->get('/abzeichen')->assertSee('Du hast 0 von 10');
    }

    public function test_new_badge_is_celebrated_once(): void
    {
        $user = User::factory()->create();
        $user->solutions()->create(['task_id' => $this->task(65)->id, 'points' => 65]);
        [$reaching, $between] = [$this->task(10), $this->task(10)];

        $this->actingAs($user)->followingRedirects()->post("/aufgaben/{$reaching->id}", ['option' => 1])
            ->assertSee('data-party', false)->assertSee('Neues Abzeichen!')->assertSee('Krone des Landgrafen');
        $this->get("/aufgaben/{$reaching->id}")->assertDontSee('data-party', false);
        $this->followingRedirects()->post("/aufgaben/{$between->id}", ['option' => 1])->assertSee('Richtig!')->assertDontSee('data-party', false);
    }
}
