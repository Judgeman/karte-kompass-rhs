<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Models\Slide;
use App\Support\SlideImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/** Einzelne Folien eines Foliensatzes */
class SlideController extends Controller
{
    public function __construct(private readonly SlideImageStore $images) {}

    public function create(Request $request, Deck $deck): View
    {
        return $this->form($deck, new Slide(['position' => max(1, $request->integer('position', $deck->slides()->count() + 1))]));
    }

    public function store(Request $request, Deck $deck): RedirectResponse
    {
        $slide = $this->save($request, $deck, new Slide);

        return redirect()->route('admin.slides.edit', [$deck, $slide])->with('status', 'Folie angelegt.');
    }

    public function edit(Deck $deck, Slide $slide): View
    {
        return $this->form($deck, $slide);
    }

    public function update(Request $request, Deck $deck, Slide $slide): RedirectResponse
    {
        $this->save($request, $deck, $slide);
        $next = $request->has('next') ? $deck->slides()->where('position', '>', $slide->position)->first() : null;

        return redirect()->route('admin.slides.edit', [$deck, $next ?? $slide])->with('status', 'Folie gespeichert.');
    }

    public function destroy(Deck $deck, Slide $slide): RedirectResponse
    {
        $files = $slide->images()->pluck('file');
        $slide->delete();
        $this->images->prune($files);
        $neighbour = $deck->slides()->where('position', '>=', $slide->position)->first() ?? $deck->slides()->get()->last();
        if ($neighbour) {
            $deck->place($neighbour, min($slide->position, $deck->slides()->count()));
        }

        return $this->toOverview($deck, $neighbour)->with('status', "„{$slide->label()}“ ist gelöscht.");
    }

    public function duplicate(Deck $deck, Slide $slide): RedirectResponse
    {
        $copy = DB::transaction(function () use ($deck, $slide) {
            $copy = $slide->copyTo($deck, $slide->position + 1);
            $deck->place($copy, $slide->position + 1);

            return $copy;
        });

        return $this->toOverview($deck, $copy)->with('status', 'Folie dupliziert.');
    }

    public function move(Request $request, Deck $deck, Slide $slide): RedirectResponse|Response
    {
        $data = $request->validate(['position' => ['required', 'integer', 'min:1']]);
        $deck->place($slide, $data['position']);

        return $request->expectsJson() ? response()->noContent() : $this->toOverview($deck, $slide);
    }

    /** Die Folie, wie sie mit den Eingaben im Formular aussähe */
    public function preview(Request $request, Deck $deck): View
    {
        $slide = new Slide($request->validate($this->textRules()));
        $edited = $deck->slides()->with('images')->find($request->integer('slide'));
        $slide->setRelation('images', $edited
            ? $edited->images->reject(fn ($image) => $request->boolean("images.{$image->id}.remove"))->values()
            : $slide->newCollection());

        return view('components.slide', ['slide' => $slide]);
    }

    private function form(Deck $deck, Slide $slide): View
    {
        return view('admin.slide-form', [
            'deck' => $deck,
            'slide' => $slide,
            'count' => $deck->slides()->count(),
            'previous' => $deck->slides()->where('position', '<', $slide->position)->get()->last(),
            'next' => $slide->exists ? $deck->slides()->where('position', '>', $slide->position)->first() : null,
        ]);
    }

    private function save(Request $request, Deck $deck, Slide $slide): Slide
    {
        $data = $request->validate($this->textRules());
        $request->validate([
            'position' => ['nullable', 'integer', 'min:1'],
            'images' => ['nullable', 'array'],
            'images.*.alt' => ['nullable', 'string', 'max:255'],
            'uploads' => ['nullable', 'array', 'max:10'],
            'uploads.*' => ['file', 'max:10240'],
        ], attributes: ['uploads' => 'Bilder', 'uploads.*' => 'Bild', 'images.*.alt' => 'Beschreibung']);

        try {
            $stored = array_map(fn ($file) => $this->images->put($file->get()), $request->file('uploads', []));
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['uploads' => $exception->getMessage()]);
        }

        $removed = DB::transaction(function () use ($request, $deck, $slide, $data, $stored) {
            $slide->fill($data);
            $isNew = ! $slide->exists;
            if ($isNew) {
                $slide->position = $deck->slides()->count() + 1;
            }
            $deck->slides()->save($slide);
            if ($isNew) {
                $deck->place($slide, $request->integer('position', $slide->position));
                $slide->refresh();
            }

            $removed = [];
            foreach ($slide->images()->get() as $image) {
                if ($request->boolean("images.{$image->id}.remove")) {
                    $image->delete();
                    $removed[] = $image->file;
                } elseif ($request->has("images.{$image->id}.alt")) {
                    $image->update(['alt' => $request->input("images.{$image->id}.alt")]);
                }
            }
            $slide->images()->createMany($stored);

            return $removed;
        });
        $this->images->prune($removed);

        return $slide;
    }

    /** @return array<string, list<mixed>> */
    private function textRules(): array
    {
        return [
            'layout' => ['required', Rule::in(array_keys(Slide::LAYOUTS))],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:10000'],
            'aside' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** Zurück zur Übersicht, genau an die Stelle der Folie */
    private function toOverview(Deck $deck, ?Slide $slide): RedirectResponse
    {
        $redirect = redirect()->route('admin.decks.edit', $deck);

        return $slide ? $redirect->withFragment("folie-{$slide->id}") : $redirect;
    }
}
