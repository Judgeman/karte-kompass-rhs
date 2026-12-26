<?php

namespace Tests\Unit;

use App\Support\Ascent;
use PHPUnit\Framework\TestCase;

class AscentTest extends TestCase
{
    public function test_every_point_is_one_metre(): void
    {
        $start = new Ascent(0);
        $this->assertSame([185, [], 'Emanuelsberg', 71], [$start->height(), $start->reached(), $start->next(), $start->metresToNext()]);
        $this->assertSame(0.0, (float) $start->progress());

        $peak = new Ascent(71);
        $this->assertSame([256, ['Emanuelsberg' => 256], 'Herrnberg', 32], [$peak->height(), $peak->reached(), $peak->next(), $peak->metresToNext()]);
        $this->assertEqualsWithDelta(.1, $peak->progress(), 1e-9);
        $this->assertEqualsWithDelta(.15, (new Ascent(87))->progress(), 1e-9);
    }

    public function test_the_highest_peak_is_the_end(): void
    {
        $top = new Ascent(5000);
        $this->assertSame([950, null, 0], [$top->height(), $top->next(), $top->metresToNext()]);
        $this->assertEqualsWithDelta(1, $top->progress(), 1e-9);
    }

    public function test_new_peak_is_reported_once(): void
    {
        $this->assertSame('Emanuelsberg', (new Ascent(75))->newPeakSince(70));
        $this->assertSame('Sahlberg', (new Ascent(140))->newPeakSince(70));
        $this->assertNull((new Ascent(80))->newPeakSince(75));
        $this->assertNull((new Ascent(80))->newPeakSince(80));
    }

    public function test_the_drawn_way_only_goes_up(): void
    {
        $heights = array_map(fn (int $step) => Ascent::ridge($step / 200)[1], range(0, 200));
        $sorted = $heights;
        rsort($sorted);
        $this->assertSame($sorted, $heights);
    }
}
