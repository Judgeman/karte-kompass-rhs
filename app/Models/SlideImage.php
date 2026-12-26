<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['file', 'alt', 'width', 'height'])]
class SlideImage extends Model
{
    public function slide(): BelongsTo
    {
        return $this->belongsTo(Slide::class);
    }

    public function url(): string
    {
        return route('decks.image', ['image' => $this, 'v' => substr($this->file, 0, 8)]);
    }
}
