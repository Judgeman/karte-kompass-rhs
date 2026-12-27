<?php

namespace App\Support;

use App\Models\Deck;
use App\Models\Slide;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use JsonException;

/**
 * Ganze Foliensätze als eine JSON-Datei. Unter files steht jedes Bild einmal in Base64, die Folien verweisen darauf.
 */
final class DeckTransfer
{
    public function __construct(private readonly SlideImageStore $images) {}

    /** @return array{deck: array<string, mixed>, slides: list<array<string, mixed>>, files: object} */
    public function export(Deck $deck): array
    {
        $slides = $deck->slides()->with('images')->get();

        return [
            'deck' => $deck->only(['title', 'description', 'offers_pdf']),
            'slides' => $slides->map(fn (Slide $slide) => [
                ...$slide->only(['layout', 'title', 'body', 'aside']),
                'images' => $slide->images->map->only(['file', 'alt'])->all(),
            ])->all(),
            'files' => (object) $slides->flatMap->images->pluck('file')->unique()
                ->mapWithKeys(fn (string $file) => [$file => base64_encode((string) $this->images->get($file))])->all(),
        ];
    }

    /**
     * Legt immer einen neuen Foliensatz als Entwurf an. Ist etwas fehlerhaft, wird nichts übernommen.
     *
     * @throws InvalidArgumentException mit einer Meldung für den Admin
     */
    public function import(string $path): Deck
    {
        $data = $this->read($path);
        $stored = [];

        try {
            return DB::transaction(function () use ($data, &$stored) {
                foreach ($data['files'] ?? [] as $name => $content) {
                    $stored[$name] = $this->images->put((string) base64_decode($content, true));
                }
                $deck = Deck::create([
                    'title' => $data['deck']['title'],
                    'description' => $data['deck']['description'] ?? null,
                    'is_published' => false,
                    'offers_pdf' => $data['deck']['offers_pdf'] ?? true,
                ]);
                foreach ($data['slides'] as $index => $entry) {
                    $slide = $deck->slides()->create([
                        'position' => $index + 1,
                        'layout' => $entry['layout'],
                        'title' => $entry['title'] ?? null,
                        'body' => $entry['body'] ?? null,
                        'aside' => $entry['aside'] ?? null,
                    ]);
                    foreach ($entry['images'] ?? [] as $image) {
                        $file = $stored[$image['file']]
                            ?? throw new InvalidArgumentException('Ein Bild von Folie '.($index + 1).' fehlt in der Datei.');
                        $slide->images()->create([...$file, 'alt' => $image['alt'] ?? null]);
                    }
                }

                return $deck;
            });
        } catch (\Throwable $exception) {
            $this->images->prune(array_column($stored, 'file'));

            throw $exception;
        }
    }

    /** @return array{deck: array<string, mixed>, slides: list<array<string, mixed>>, files?: array<string, string>} */
    private function read(string $path): array
    {
        try {
            $data = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($path)), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("Kein gültiges JSON: {$exception->getMessage()}");
        }

        $validator = Validator::make(is_array($data) ? $data : [], [
            'deck' => ['required', 'array'],
            'deck.title' => ['required', 'string', 'max:255'],
            'deck.description' => ['nullable', 'string', 'max:2000'],
            'deck.offers_pdf' => ['nullable', 'boolean'],
            'slides' => ['required', 'list', 'max:500'],
            'slides.*' => ['array'],
            'slides.*.layout' => ['required', Rule::in(array_keys(Slide::LAYOUTS))],
            'slides.*.title' => ['nullable', 'string', 'max:255'],
            'slides.*.body' => ['nullable', 'string', 'max:10000'],
            'slides.*.aside' => ['nullable', 'string', 'max:10000'],
            'slides.*.images' => ['nullable', 'list', 'max:10'],
            'slides.*.images.*' => ['array'],
            'slides.*.images.*.file' => ['required', 'string'],
            'slides.*.images.*.alt' => ['nullable', 'string', 'max:255'],
            'files' => ['nullable', 'array'],
            'files.*' => ['string'],
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException('Das ist kein Foliensatz aus dieser App. '.$validator->errors()->first());
        }

        return $data;
    }
}
