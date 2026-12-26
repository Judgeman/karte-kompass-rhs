<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPassword;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'approved_at' => 'datetime',
        ];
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

    /** Überschreibt die englische Standardnachricht von Laravel. */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function hasProgress(): bool
    {
        return $this->solutions()->exists() || $this->attempts()->exists() || $this->hintUses()->exists();
    }

    /** Löscht Punkte, Antworten und genutzte Lösungshilfen, damit alle Aufgaben wieder offen sind. */
    public function resetProgress(): void
    {
        DB::transaction(function () {
            $this->solutions()->delete();
            $this->attempts()->delete();
            $this->hintUses()->delete();
        });
    }

    public function totalPoints(): int
    {
        return (int) $this->solutions()->sum('points');
    }
}
