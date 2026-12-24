<?php

namespace App\Support;

/**
 * Liest eine Breiten- oder Längenangabe in den üblichen Schreibweisen:
 *   51,31275          Dezimalgrad
 *   N 51° 18,765'     Grad und Dezimalminuten
 *   51°18'45,9"N      Grad, Minuten, Sekunden
 */
final class CoordinateParser
{
    private const PATTERN = '/^(?<pre>[NSEOW])?\s*(?<sign>[+-])?\s*(?<deg>\d{1,3}(?:\.\d+)?)'
        .'(?:(?:\s*°\s*|\s+)(?<min>\d{1,2}(?:\.\d+)?)'
        .'(?:(?:\s*\'\s*|\s+)(?<sec>\d{1,2}(?:\.\d+)?)\s*"?|\s*\'?)|\s*°?)'
        .'\s*(?<post>[NSEOW])?$/u';

    public static function latitude(string $value): ?float
    {
        return self::parse($value, ['N' => 1, 'S' => -1], 90);
    }

    public static function longitude(string $value): ?float
    {
        return self::parse($value, ['E' => 1, 'O' => 1, 'W' => -1], 180);
    }

    /** @param array<string, int> $directions */
    private static function parse(string $value, array $directions, int $max): ?float
    {
        $value = mb_strtoupper(trim($value));
        $value = str_replace(["''", '″', '”', '“', '„'], '"', $value);
        $value = str_replace(['′', '’', '‘', '´', '`'], "'", $value);
        $value = str_replace(['º', '−', ',', "\u{00A0}"], ['°', '-', '.', ' '], $value);

        if (! preg_match(self::PATTERN, $value, $m, PREG_UNMATCHED_AS_NULL)) {
            return null;
        }

        $direction = $m['pre'] ?? $m['post'];

        // Zwei Himmelsrichtungen, Richtung der falschen Achse oder Richtung plus Vorzeichen
        if (($m['pre'] && $m['post'])
            || ($direction && ! isset($directions[$direction]))
            || ($direction && $m['sign'])) {
            return null;
        }

        // Nachkommastellen sind nur bei der jeweils kleinsten Einheit sinnvoll
        if (($m['min'] !== null && str_contains($m['deg'], '.'))
            || ($m['sec'] !== null && str_contains($m['min'], '.'))) {
            return null;
        }

        $min = (float) $m['min'];
        $sec = (float) $m['sec'];
        $degrees = (float) $m['deg'] + $min / 60 + $sec / 3600;

        if ($min >= 60 || $sec >= 60 || $degrees > $max) {
            return null;
        }

        $factor = $direction ? $directions[$direction] : ($m['sign'] === '-' ? -1 : 1);

        return $factor * $degrees;
    }
}
