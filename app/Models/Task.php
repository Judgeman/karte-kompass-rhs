<?php

namespace App\Models;

use App\Enums\TaskType;
use App\Support\Geo;
use App\Support\Utmref;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'title', 'location', 'description', 'explanation', 'type', 'config', 'points', 'penalty', 'hint_cost', 'position', 'is_published'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /** Missweisung bei Rotenburg an der Fulda Anfang 2027 nach WMM 2025, Ost ist positiv */
    public const DEFAULT_DECLINATION = 4.1;

    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'config' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /** Veröffentlichte Aufgaben eines Orts, in der Reihenfolge der Übersicht */
    #[Scope]
    protected function inLocation(Builder $query, string $location): void
    {
        $query->select('tasks.*')
            ->join('categories', 'categories.id', '=', 'tasks.category_id')
            ->where('tasks.location', $location)
            ->where('tasks.is_published', true)
            ->orderBy('categories.position')->orderBy('categories.name')
            ->orderBy('tasks.position')->orderBy('tasks.id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function hintUses(): HasMany
    {
        return $this->hasMany(HintUse::class);
    }

    public function solutions(): HasMany
    {
        return $this->hasMany(Solution::class);
    }

    /** Koordinatengitter der Karte: "utmref" oder "geo" (Grad und Minuten) */
    public function grid(): string
    {
        return $this->config['grid'] ?? 'geo';
    }

    /** Geländeaufgabe mit Ausgangspunkt und Marschrichtung statt einer Zielkoordinate */
    public function startsFromPoint(): bool
    {
        return $this->type === TaskType::Field && $this->config['mode'] === 'bearing';
    }

    public function showsMap(): bool
    {
        return match ($this->type) {
            // Beide zeigen ihre Karte nur auf Wunsch des Admins
            TaskType::Number, TaskType::Field => $this->config['show_map'] ?? false,
            default => $this->type->usesMap(),
        };
    }

    /** Lösungshilfe: die Marschrichtung, umgerechnet für einen Kompass, der nach magnetisch Nord zeigt */
    public function hint(): ?string
    {
        if (! $this->startsFromPoint()) {
            return null;
        }

        $c = $this->config;
        $declination = (float) ($c['declination'] ?? self::DEFAULT_DECLINATION);
        $bearing = round(Geo::bearing($c['from_lat'], $c['from_lng'], $c['lat'], $c['lng']));
        $compass = ((int) round($bearing - $declination) + 360) % 360;
        $degrees = fn (float $value) => str_replace('.', ',', (string) round($value, 1)).'°';

        if ($declination == 0) {
            return "Hier gibt es keine Missweisung. Stell am Kompass {$compass}° ein.";
        }

        [$direction, $rule, $sign] = $declination > 0
            ? ['Ost', 'Bei östlicher Missweisung ziehst du sie ab', '−']
            : ['West', 'Bei westlicher Missweisung zählst du sie dazu', '+'];

        return "Stell am Kompass {$compass}° ein. Die Missweisung beträgt hier {$degrees(abs($declination))} {$direction}. "
            ."{$rule}: {$degrees($bearing % 360)} {$sign} {$degrees(abs($declination))}, gerundet {$compass}°.";
    }

    /**
     * Angaben, mit denen das Ziel einer Geländeaufgabe zu finden ist.
     *
     * @return array<string, string> Beschriftung => Wert
     */
    public function fieldInstructions(): array
    {
        $c = $this->config;
        $format = fn (float $lat, float $lng) => $this->grid() === 'utmref'
            ? Utmref::format($lat, $lng)
            : Geo::formatDegrees($lat, $lng);

        if (! $this->startsFromPoint()) {
            return ['Zielkoordinate' => $format($c['lat'], $c['lng'])];
        }

        $bearing = Geo::bearing($c['from_lat'], $c['from_lng'], $c['lat'], $c['lng']);
        $distance = Geo::distance($c['from_lat'], $c['from_lng'], $c['lat'], $c['lng']);

        return [
            'Ausgangspunkt' => $format($c['from_lat'], $c['from_lng']),
            'Marschrichtung' => ((int) round($bearing) % 360).'°',
            'Entfernung' => number_format(round($distance), 0, ',', '.').' m',
        ];
    }

    /** Punkte, die der Benutzer nach Abzug von Fehlversuchen und Lösungshilfe noch bekommen kann */
    public function availablePoints(User $user): int
    {
        $failed = $this->attempts()->whereBelongsTo($user)->where('is_correct', false)->count();

        $hint = (int) $this->hintUses()->whereBelongsTo($user)->sum('points');

        return max(0, $this->points - $failed * $this->penalty - $hint);
    }

    /**
     * Kartendaten für den Browser. Enthält nie die gesuchte Position selbst,
     * außer sie ist als Markierung ohnehin Teil der Aufgabe.
     *
     * @return array<string, mixed>
     */
    public function mapData(): array
    {
        return ['grid' => $this->grid()] + match ($this->type) {
            TaskType::Coordinates => [
                'view' => $this->view(),
                'marker' => [$this->config['lat'], $this->config['lng']],
            ],
            TaskType::MapPoint => ['view' => $this->view()],
            TaskType::Number => [
                'from' => [$this->config['from_lat'], $this->config['from_lng']],
                'to' => [$this->config['to_lat'], $this->config['to_lng']],
                'scale' => $this->config['scale'],
            ],
            TaskType::Bearing => [
                'from' => [$this->config['from_lat'], $this->config['from_lng']],
                'to' => [$this->config['to_lat'], $this->config['to_lng']],
            ],
            TaskType::Field => [
                'view' => $this->view(),
                // Das Ziel geht nie an den Browser, nur der Ausgangspunkt
                'from' => $this->startsFromPoint() ? [$this->config['from_lat'], $this->config['from_lng']] : null,
            ],
            default => [],
        };
    }

    /** @return array{lat: float, lng: float, zoom: int} */
    private function view(): array
    {
        return [
            'lat' => $this->config['view_lat'],
            'lng' => $this->config['view_lng'],
            'zoom' => $this->config['view_zoom'],
        ];
    }
}
