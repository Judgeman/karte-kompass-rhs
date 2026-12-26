<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Einmal-Code für die Registrierung */
#[Fillable(['code', 'note', 'user_id', 'used_at'])]
class Invitation extends Model
{
    /** Ohne leicht verwechselbare Zeichen wie 0/O und 1/I/L */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected function casts(): array
    {
        return ['used_at' => 'datetime'];
    }

    public static function generateCode(): string
    {
        $code = '';
        for ($i = 0; $i < 10; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return substr($code, 0, 5).'-'.substr($code, 5);
    }

    /** Öffnet die Registrierung mit eingetragenem Code */
    public function link(): string
    {
        return route('register', ['code' => $this->code]);
    }

    /** Gleicht Kleinschreibung, Leerzeichen und fehlende Bindestriche beim Abtippen aus. */
    public static function normalizeCode(string $code): string
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return substr($code, 0, 5).'-'.substr($code, 5);
    }

    /** Löst den Code ein. Liefert false, wenn es ihn nicht gibt oder er schon benutzt wurde. */
    public static function redeem(string $code, User $user): bool
    {
        // Prüfen und Entwerten in einer Abfrage, damit ein Code nie zweimal zählt
        return self::query()->unused()
            ->where('code', self::normalizeCode($code))
            ->update(['user_id' => $user->id, 'used_at' => now()]) === 1;
    }

    public function scopeUnused(Builder $query): void
    {
        $query->whereNull('used_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
