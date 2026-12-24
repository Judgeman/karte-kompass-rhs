<?php

namespace Tests\Unit;

use App\Support\Geo;
use PHPUnit\Framework\TestCase;

class GeoTest extends TestCase
{
    public function test_distance(): void
    {
        // Eine Breitenminute entspricht rund einer Seemeile
        $this->assertEqualsWithDelta(1853, Geo::distance(51, 9, 51 + 1 / 60, 9), 2);
        $this->assertSame(0.0, Geo::distance(51, 9, 51, 9));
    }

    public function test_bearing_in_all_four_directions(): void
    {
        $this->assertEqualsWithDelta(0, Geo::bearing(51, 9, 51.01, 9), 0.01);
        $this->assertEqualsWithDelta(90, Geo::bearing(51, 9, 51, 9.01), 0.01);
        $this->assertEqualsWithDelta(180, Geo::bearing(51, 9, 50.99, 9), 0.01);
        $this->assertEqualsWithDelta(270, Geo::bearing(51, 9, 51, 8.99), 0.01);
    }

    public function test_angle_difference_wraps_around_north(): void
    {
        $this->assertEqualsWithDelta(4, Geo::angleDifference(358, 2), 1e-9);
        $this->assertEqualsWithDelta(0, Geo::angleDifference(360, 0), 1e-9);
        $this->assertEqualsWithDelta(180, Geo::angleDifference(90, 270), 1e-9);
    }
}
