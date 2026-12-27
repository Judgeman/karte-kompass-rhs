<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** Eine Bestenliste mit ausgewählten Benutzern. Wer den Link kennt, sieht sie, auf Wunsch nur mit Anmeldung. */
#[Fillable(['title', 'is_active', 'requires_login', 'shows_overall'])]
class Leaderboard extends Model
{
    protected static function booted(): void
    {
        static::creating(fn (self $leaderboard) => $leaderboard->token ??= Str::random(32));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'requires_login' => 'boolean', 'shows_overall' => 'boolean'];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function link(): string
    {
        return route('leaderboards.show', $this->token);
    }
}
