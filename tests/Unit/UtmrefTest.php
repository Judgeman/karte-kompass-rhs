<?php

namespace Tests\Unit;

use App\Support\Utmref;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UtmrefTest extends TestCase
{
    /** Erwartete Werte stammen aus der unabhängigen Python-Bibliothek mgrs. */
    #[DataProvider('references')]
    public function test_matches_reference_values(float $lat, float $lng, string $expected): void
    {
        $this->assertSame($expected, Utmref::format($lat, $lng));

        $point = Utmref::parse($expected, '32U');
        $this->assertEqualsWithDelta($lat, $point['lat'], 0.00001);
        $this->assertEqualsWithDelta($lng, $point['lng'], 0.00002);
    }

    public static function references(): array
    {
        return [
            [51.31619, 9.39339, '32U NB 27415 85060'],
            [52.51628, 13.3777, '33U UU 89917 19699'],
            [47.42112, 10.98536, '32T PT 49745 53874'],
            [54.18241, 7.88553, '32U MF 27268 04390'],
            [-33.85678, 151.2153, '56H LH 34900 52290'],
            [40.68925, -74.0445, '18T WL 80735 04700'],
        ];
    }

    public function test_fewer_digits_name_a_larger_square(): void
    {
        $this->assertSame('32U NB 27 85', Utmref::format(51.31619, 9.39339, 2));
        $this->assertSame(1000, Utmref::parse('32U NB 27 85', '')['size']);
        $this->assertSame(10, Utmref::parse('NB 2741 8506', '32U')['size']);
    }

    #[DataProvider('invalid')]
    public function test_rejects_invalid_input(string $value): void
    {
        $this->assertNull(Utmref::parse($value, '32U'));
    }

    public static function invalid(): array
    {
        return [
            'leer' => [''],
            'ungleich viele Ziffern' => ['32U NB 274 85'],
            'ungerade Ziffernzahl' => ['32U NB 27485'],
            'Buchstabe I gibt es nicht' => ['32U IB 27 85'],
            'Quadrat gehört nicht zur Zone' => ['32U AB 27 85'],
            'Zone 61' => ['61U AB 27 85'],
            'Band passt nicht zum Quadrat' => ['32U NN 27 85'],
            'zu viele Ziffern' => ['32U NB 274155 850605'],
        ];
    }
}
