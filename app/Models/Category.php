<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'picture', 'position'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /** Bilder zur Auswahl, gezeichnet in resources/views/components/picture. Nur hill entsteht je Kategorie neu. */
    public const PICTURES = [
        'hill' => 'Höhenlinien',
        'coordinates' => 'Kartengitter',
        'map' => 'Wanderkarte',
        'compass' => 'Kompass',
        'terrain' => 'Landschaft',
    ];

    protected $attributes = ['picture' => 'hill'];

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('position')->orderBy('id');
    }

    public function publishedTasks(): HasMany
    {
        return $this->tasks()->where('is_published', true);
    }
}
