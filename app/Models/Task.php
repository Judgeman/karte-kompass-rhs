<?php

namespace App\Models;

use App\Enums\TaskType;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'title', 'description', 'explanation', 'type', 'config', 'points', 'position', 'is_published'])]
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

    /**
     * Kartendaten für den Browser. Enthält nie die gesuchte Position selbst,
     * außer sie ist als Markierung ohnehin Teil der Aufgabe.
     *
     * @return array<string, mixed>
     */
    public function mapData(): array
    {
        return match ($this->type) {
            TaskType::Coordinates => [
                'view' => $this->view(),
                'marker' => [$this->config['lat'], $this->config['lng']],
            ],
            TaskType::MapPoint => ['view' => $this->view()],
            TaskType::Bearing => [
                'from' => [$this->config['from_lat'], $this->config['from_lng']],
                'to' => [$this->config['to_lat'], $this->config['to_lng']],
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
