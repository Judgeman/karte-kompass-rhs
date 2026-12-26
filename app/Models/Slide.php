<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;

/** Eine Folie. body und aside (rechte Spalte) sind Markdown. */
#[Fillable(['position', 'layout', 'title', 'body', 'aside'])]
class Slide extends Model
{
    public const LAYOUTS = [
        'content' => 'Inhalt',
        'section' => 'Zwischentitel',
        'cover' => 'Titelfolie',
    ];

    protected $attributes = ['layout' => 'content'];

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(SlideImage::class)->orderBy('id');
    }

    /** Überschrift oder ersatzweise der Anfang des Texts */
    public function label(): string
    {
        return $this->title ?: (Str::limit(trim(strip_tags((string) self::html($this->body))), 40) ?: 'Folie ohne Titel');
    }

    public function copyTo(Deck $deck, int $position): self
    {
        $copy = $deck->slides()->create([...$this->only(['layout', 'title', 'body', 'aside']), 'position' => $position]);
        foreach ($this->images as $image) {
            $copy->images()->create($image->only(['file', 'alt', 'width', 'height']));
        }

        return $copy;
    }

    public static function html(?string $markdown): HtmlString
    {
        return new HtmlString(Str::markdown($markdown ?? '', [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
            'external_link' => ['open_in_new_window' => true],
        ], [new ExternalLinkExtension]));
    }
}
