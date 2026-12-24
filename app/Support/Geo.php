<?php

namespace App\Support;

final class Geo
{
    private const EARTH_RADIUS_M = 6371008.8;

    /** Entfernung zweier Punkte in Metern (Haversine). */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_M * asin(min(1.0, sqrt($a)));
    }

    /** Peilung von Punkt 1 nach Punkt 2 in Grad (0 bis < 360), bezogen auf geografisch Nord. */
    public static function bearing(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1 = deg2rad($lat1);
        $lat2 = deg2rad($lat2);
        $dLng = deg2rad($lng2 - $lng1);

        $y = sin($dLng) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLng);

        return fmod(rad2deg(atan2($y, $x)) + 360, 360);
    }

    /** Zum Beispiel "N 50° 59,707' E 9° 43,732'" */
    public static function formatDegrees(float $lat, float $lng): string
    {
        $format = function (float $value, string $positive, string $negative): string {
            // Erst runden, damit nie 60,000' entsteht
            $thousandths = (int) round(abs($value) * 60000);

            return sprintf("%s %d° %s'", $value < 0 ? $negative : $positive,
                intdiv($thousandths, 60000), number_format(($thousandths % 60000) / 1000, 3, ',', ''));
        };

        return $format($lat, 'N', 'S').' '.$format($lng, 'E', 'W');
    }

    /** Kleinster Winkel zwischen zwei Richtungen (0 bis 180), auch über Nord hinweg. */
    public static function angleDifference(float $a, float $b): float
    {
        $diff = fmod(abs($a - $b), 360);

        return min($diff, 360 - $diff);
    }
}
