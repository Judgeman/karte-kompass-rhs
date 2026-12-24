<?php

namespace App\Models;

use App\Enums\TaskType;
use App\Support\Geo;
use App\Support\Utmref;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'title', 'description', 'explanation', 'type', 'config', 'points', 'penalty', 'position', 'is_published'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'config' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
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
        return $this->type->usesMap() && ($this->type !== TaskType::Field || $this->config['show_map']);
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

    /** Punkte, die der Benutzer nach Abzug seiner Fehlversuche noch bekommen kann */
    public function availablePoints(User $user): int
    {
        $failed = $this->attempts()->whereBelongsTo($user)->where('is_correct', false)->count();

        return max(0, $this->points - $failed * $this->penalty);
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
