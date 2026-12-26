<?php

namespace App\Support;

use App\Models\SlideImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

/** Bilddateien der Folien. Gleiche Bilder liegen nur einmal auf der Platte, auch wenn mehrere Folien sie zeigen. */
final class SlideImageStore
{
    /** SVG fehlt bewusst, es könnte Skripte enthalten. */
    private const EXTENSIONS = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];

    /**
     * @return array{file: string, width: int, height: int}
     *
     * @throws InvalidArgumentException wenn der Inhalt kein erlaubtes Bild ist
     */
    public function put(string $content): array
    {
        $size = @getimagesizefromstring($content);
        $extension = self::EXTENSIONS[$size[2] ?? 0] ?? null;
        if ($extension === null || $size[0] < 1 || $size[1] < 1) {
            throw new InvalidArgumentException('Erlaubt sind Bilder im Format JPG, PNG, WebP oder GIF.');
        }

        $file = hash('sha256', $content).'.'.$extension;
        if (! $this->disk()->exists($this->path($file)) && ! $this->disk()->put($this->path($file), $content)) {
            throw new RuntimeException('Das Bild ließ sich nicht speichern. Darf PHP in storage/app schreiben?');
        }

        return ['file' => $file, 'width' => $size[0], 'height' => $size[1]];
    }

    public function get(string $file): ?string
    {
        return $this->disk()->get($this->path($file));
    }

    public function absolutePath(string $file): ?string
    {
        return $this->disk()->exists($this->path($file)) ? $this->disk()->path($this->path($file)) : null;
    }

    /**
     * Löscht die Dateien, die keine Folie mehr zeigt.
     *
     * @param  iterable<string>  $files
     */
    public function prune(iterable $files): void
    {
        $files = collect($files)->unique();
        $used = SlideImage::whereIn('file', $files)->pluck('file');
        $this->disk()->delete($files->diff($used)->map($this->path(...))->values()->all());
    }

    private function path(string $file): string
    {
        return 'folien/'.$file;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
