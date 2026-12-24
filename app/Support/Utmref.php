<?php

namespace App\Support;

/**
 * Umrechnung zwischen geografischen Koordinaten (WGS84), UTM und UTMREF (auch MGRS genannt).
 *
 * Nordwerte sind auf der Südhalbkugel hier negativ, also ohne den üblichen Zuschlag von 10.000 km.
 * Die Sonderzonen um Südnorwegen und Spitzbergen sind nicht berücksichtigt.
 * Gegenstück im Browser: public/js/utmref.js
 */
final class Utmref
{
    private const BANDS = 'CDEFGHJKLMNPQRSTUVWX';

    private const COLUMNS = ['ABCDEFGH', 'JKLMNPQR', 'STUVWXYZ'];

    private const ROWS = 'ABCDEFGHJKLMNPQRSTUV';

    private const SCALE = 0.9996;

    public static function zone(float $lng): int
    {
        return min(60, max(1, (int) floor(($lng + 180) / 6) + 1));
    }

    /** @return array{0: float, 1: float} Ost- und Nordwert in Metern */
    public static function toUtm(float $lat, float $lng, int $zone): array
    {
        [$e, $radius, $alpha] = self::constants();
        $phi = deg2rad($lat);
        $lambda = deg2rad($lng - self::centralMeridian($zone));

        $t = sinh(atanh(sin($phi)) - $e * atanh($e * sin($phi)));
        $xi0 = atan2($t, cos($lambda));
        $eta0 = asinh(sin($lambda) / hypot($t, cos($lambda)));

        $xi = $xi0;
        $eta = $eta0;
        foreach ($alpha as $i => $a) {
            $k = 2 * ($i + 1);
            $xi += $a * sin($k * $xi0) * cosh($k * $eta0);
            $eta += $a * cos($k * $xi0) * sinh($k * $eta0);
        }

        return [500000 + self::SCALE * $radius * $eta, self::SCALE * $radius * $xi];
    }

    /** @return array{0: float, 1: float} Breite und Länge in Grad */
    public static function fromUtm(float $easting, float $northing, int $zone): array
    {
        [$e, $radius, , $beta] = self::constants();
        $xi = $northing / (self::SCALE * $radius);
        $eta = ($easting - 500000) / (self::SCALE * $radius);

        $xi0 = $xi;
        $eta0 = $eta;
        foreach ($beta as $i => $b) {
            $k = 2 * ($i + 1);
            $xi0 -= $b * sin($k * $xi) * cosh($k * $eta);
            $eta0 -= $b * cos($k * $xi) * sinh($k * $eta);
        }

        $psi = atanh(sin($xi0) / cosh($eta0));
        $phi = asin(tanh($psi));
        for ($i = 0; $i < 6; $i++) {
            $phi = asin(tanh($psi + $e * atanh($e * sin($phi))));
        }

        return [rad2deg($phi), self::centralMeridian($zone) + rad2deg(atan2(sinh($eta0), cos($xi0)))];
    }

    /** Zum Beispiel "32U NB 27413 85123". $digits ist die Stellenzahl je Richtung (1 bis 5). */
    public static function format(float $lat, float $lng, int $digits = 5): string
    {
        $zone = self::zone($lng);
        [$easting, $northing] = self::toUtm($lat, $lng, $zone);
        $size = 10 ** (5 - $digits);

        $row = (int) floor($northing / 100000) + ($zone % 2 === 0 ? 5 : 0);
        $square = self::COLUMNS[($zone - 1) % 3][(int) floor($easting / 100000) - 1]
            .self::ROWS[(($row % 20) + 20) % 20];

        $part = fn (float $value) => str_pad(
            (string) (int) floor(($value - floor($value / 100000) * 100000) / $size), $digits, '0', STR_PAD_LEFT
        );

        return self::gridZone($lat, $lng).' '.$square.' '.$part($easting).' '.$part($northing);
    }

    /** Zonenfeld, zum Beispiel "32U" */
    public static function gridZone(float $lat, float $lng): string
    {
        return self::zone($lng).self::BANDS[min(19, max(0, (int) floor(($lat + 80) / 8)))];
    }

    /**
     * Liest eine UTMREF-Angabe mit 1 bis 5 Ziffern je Richtung. Fehlt das Zonenfeld, gilt $defaultZone.
     *
     * @return array{lat: float, lng: float, zone: int, easting: float, northing: float, size: int}|null
     *                                                                                                   Mitte des bezeichneten Quadrats und dessen Kantenlänge in Metern
     */
    public static function parse(string $value, string $defaultZone): ?array
    {
        $value = strtoupper(trim(preg_replace('/\s+/u', ' ', $value)));

        if (! preg_match('/^(?:(\d{1,2}) ?([C-HJ-NP-X]) ?)?([A-HJ-NP-Z])([A-HJ-NP-V]) ?(\d+)(?: (\d+))?$/', $value, $m)) {
            return null;
        }

        if ($m[1] === '') {
            preg_match('/^(\d+)(\w)$/', $defaultZone, $default);
            [, $m[1], $m[2]] = $default;
        }

        [$east, $north] = isset($m[6]) ? [$m[5], $m[6]] : [
            substr($m[5], 0, intdiv(strlen($m[5]), 2)),
            substr($m[5], intdiv(strlen($m[5]), 2)),
        ];
        $digits = strlen($east);
        $zone = (int) $m[1];

        if ($digits !== strlen($north) || $digits < 1 || $digits > 5 || $zone < 1 || $zone > 60) {
            return null;
        }

        $column = strpos(self::COLUMNS[($zone - 1) % 3], $m[3]);
        if ($column === false) {
            return null;
        }

        $size = 10 ** (5 - $digits);
        $row = strpos(self::ROWS, $m[4]) - ($zone % 2 === 0 ? 5 : 0);
        $easting = ($column + 1) * 100000 + ((int) $east + 0.5) * $size;
        $bandSouth = strpos(self::BANDS, $m[2]) * 8 - 80;
        $bandNorth = $m[2] === 'X' ? 84 : $bandSouth + 8;

        // Die Zeilenbuchstaben wiederholen sich alle 2000 km, das Zonenfeld macht sie eindeutig
        for ($cycle = -5; $cycle <= 5; $cycle++) {
            $northing = ($row + 20 * $cycle) * 100000 + ((int) $north + 0.5) * $size;
            if (abs($northing) > 9400000) {
                continue;
            }
            [$lat, $lng] = self::fromUtm($easting, $northing, $zone);

            // Ein Quadrat kann knapp über den Rand seines Zonenfelds ragen
            if ($lat > $bandSouth - 1 && $lat < $bandNorth + 1) {
                return compact('lat', 'lng', 'zone', 'easting', 'northing', 'size');
            }
        }

        return null;
    }

    private static function centralMeridian(int $zone): int
    {
        return $zone * 6 - 183;
    }

    /** @return array{0: float, 1: float, 2: list<float>, 3: list<float>} Exzentrizität, Radius und Krüger-Reihen für WGS84 */
    private static function constants(): array
    {
        static $constants = null;

        if ($constants === null) {
            $f = 1 / 298.257223563;
            $n = $f / (2 - $f);
            $constants = [
                sqrt($f * (2 - $f)),
                6378137 / (1 + $n) * (1 + $n ** 2 / 4 + $n ** 4 / 64),
                [
                    $n / 2 - 2 / 3 * $n ** 2 + 5 / 16 * $n ** 3 + 41 / 180 * $n ** 4,
                    13 / 48 * $n ** 2 - 3 / 5 * $n ** 3 + 557 / 1440 * $n ** 4,
                    61 / 240 * $n ** 3 - 103 / 140 * $n ** 4,
                    49561 / 161280 * $n ** 4,
                ],
                [
                    $n / 2 - 2 / 3 * $n ** 2 + 37 / 96 * $n ** 3 - 1 / 360 * $n ** 4,
                    1 / 48 * $n ** 2 + 1 / 15 * $n ** 3 - 437 / 1440 * $n ** 4,
                    17 / 480 * $n ** 3 - 37 / 840 * $n ** 4,
                    4397 / 161280 * $n ** 4,
                ],
            ];
        }

        return $constants;
    }
}
