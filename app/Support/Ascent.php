<?php

namespace App\Support;

/** Der Aufstieg von der Fulda zu den Gipfeln der Umgebung: Jeder Punkt ist ein Höhenmeter. */
final readonly class Ascent
{
    /** Höhe der Fulda in Rotenburg */
    public const START = 185;

    /** Gipfel mit ihrer Höhe in Metern, aufsteigend */
    public const PEAKS = [
        'Emanuelsberg' => 256,
        'Herrnberg' => 288,
        'Sahlberg' => 317,
        'Teufelsberg' => 376,
        'Alter Turm' => 418,
        'Kleiner Steinkopf' => 454,
        'Alheimer' => 549,
        'Knüllköpfchen' => 634,
        // 2025 neu vermessen, ältere Karten nennen 754 m
        'Hoher Meißner' => 750,
        'Wasserkuppe' => 950,
    ];

    public function __construct(private int $points) {}

    /** Über dem letzten Gipfel geht es nicht weiter hinauf. */
    public function height(): int
    {
        return min(self::START + $this->points, max(self::PEAKS));
    }

    /** @return array<string, int> */
    public function reached(): array
    {
        return array_filter(self::PEAKS, fn (int $height) => $height <= $this->height());
    }

    public function next(): ?string
    {
        return array_key_first(array_diff_key(self::PEAKS, $this->reached()));
    }

    public function metresToNext(): int
    {
        return $this->next() === null ? 0 : self::PEAKS[$this->next()] - $this->height();
    }

    /** @return array<string, int> die Gipfel, die seit diesem früheren Punktestand dazukamen */
    public function newPeaksSince(int $points): array
    {
        return array_diff_key($this->reached(), (new self($points))->reached());
    }

    /** Fortschritt auf dem gezeichneten Weg von 0 bis 1, mit gleich langen Etappen zwischen den Gipfeln */
    public function progress(): float
    {
        $stage = count($this->reached());
        $heights = [self::START, ...array_values(self::PEAKS)];
        $within = $this->next() === null ? 0 : ($this->height() - $heights[$stage]) / ($heights[$stage + 1] - $heights[$stage]);

        return ($stage + $within) / count(self::PEAKS);
    }

    /**
     * Punkt auf dem gezeichneten Bergrücken in Prozent der Bildbreite und -höhe. An jedem Gipfel flacht er ab.
     *
     * @return array{float, float}
     */
    public static function ridge(float $progress): array
    {
        $stages = 2 * M_PI * count(self::PEAKS);
        $rise = $progress - .9 * sin($stages * $progress) / $stages;

        return [round(5 + 87 * $progress, 2), round(86 - 60 * $rise, 2)];
    }
}
