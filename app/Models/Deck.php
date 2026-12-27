<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** Ein Foliensatz */
#[Fillable(['title', 'description', 'is_published', 'offers_pdf'])]
class Deck extends Model
{
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'offers_pdf' => 'boolean'];
    }

    /** Für den Menüpunkt. Vor „Datenbank aktualisieren“ gibt es die Tabelle noch nicht. */
    public static function anyPublished(): bool
    {
        return (bool) rescue(fn () => self::where('is_published', true)->exists(), false, report: false);
    }

    public function slides(): HasMany
    {
        return $this->hasMany(Slide::class)->orderBy('position')->orderBy('id');
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->is_published || $user->is_admin;
    }

    /** Admins können das PDF immer laden, zum Beispiel für den Ausdruck. */
    public function offersPdfTo(User $user): bool
    {
        return $this->offers_pdf || $user->is_admin;
    }

    /** Setzt die Folie an die Stelle $position (ab 1) und nummeriert alle neu. */
    public function place(Slide $slide, int $position): void
    {
        DB::transaction(function () use ($slide, $position) {
            $ids = $this->slides()->whereKeyNot($slide->id)->pluck('id')->all();
            array_splice($ids, max(0, $position - 1), 0, [$slide->id]);
            foreach ($ids as $index => $id) {
                $this->slides()->whereKey($id)->where('position', '!=', $index + 1)->update(['position' => $index + 1]);
            }
        });
    }

    /** Die Kopie ist ein Entwurf, damit sie niemand sieht, bevor sie fertig ist. */
    public function duplicate(): self
    {
        return DB::transaction(function () {
            $copy = self::create([
                'title' => mb_substr($this->title, 0, 240).' (Kopie)',
                'description' => $this->description,
                'is_published' => false,
                'offers_pdf' => $this->offers_pdf ?? true,
            ]);
            foreach ($this->slides()->with('images')->get() as $slide) {
                $slide->copyTo($copy, $slide->position);
            }

            return $copy;
        });
    }
}
