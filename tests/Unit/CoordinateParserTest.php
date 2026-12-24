<?php

namespace Tests\Unit;

use App\Support\CoordinateParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CoordinateParserTest extends TestCase
{
    #[DataProvider('validLatitudes')]
    public function test_reads_common_notations(string $input, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, CoordinateParser::latitude($input), 0.00001);
    }

    public static function validLatitudes(): array
    {
        return [
            ['51.31275', 51.31275],
            ['51,31275', 51.31275],
            ['-33,5°', -33.5],
            ['S 33,5', -33.5],
            ["N 51° 18,765'", 51.31275],
            ['n51 18.765', 51.31275],
            ['51° 18′ N', 51.3],
            ["51°18'45,9\"N", 51.31275],
            ['51° 18’ 45,9” N', 51.31275],
            ["51° 18' 45,9''", 51.31275],
            ['51 18 45.9', 51.31275],
        ];
    }

    #[DataProvider('invalidLatitudes')]
    public function test_rejects_unreadable_input(string $input): void
    {
        $this->assertNull(CoordinateParser::latitude($input));
    }

    public static function invalidLatitudes(): array
    {
        return [[''], ['abc'], ['91'], ['1234'], ["51° 60'"], ["51,5° 18'"], ["51° 18,5' 3\""], ['E 51'], ['N 51 S'], ['S -51'], ['51,3 9,4 1 2']];
    }

    public function test_longitude_accepts_german_and_english_east(): void
    {
        $this->assertSame(9.5, CoordinateParser::longitude('E 9,5'));
        $this->assertSame(9.5, CoordinateParser::longitude("O 9° 30'"));
        $this->assertSame(-9.5, CoordinateParser::longitude('9.5 W'));
        $this->assertNull(CoordinateParser::longitude('N 9,5'));
    }
}
