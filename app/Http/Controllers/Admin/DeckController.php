<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Models\SlideImage;
use App\Support\DeckTransfer;
use App\Support\SlideImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeckController extends Controller
{
    /** Hier abgelegte Dateien lassen sich auch dann einspielen, wenn sie für einen Upload zu groß sind. */
    private const DROP_FOLDER = 'app/folien-import';

    public function index(): View
    {
        return view('admin.decks', [
            'decks' => Deck::withCount('slides')->orderBy('title')->get(),
            'maxBytes' => (int) UploadedFile::getMaxFilesize(),
            'dropped' => array_keys($this->droppedFiles()),
            'dropFolder' => 'storage/'.self::DROP_FOLDER,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $deck = Deck::create($request->validate(['title' => ['required', 'string', 'max:255']]));

        return redirect()->route('admin.decks.edit', $deck)->with('status', 'Foliensatz angelegt. Füge jetzt die erste Folie hinzu.');
    }

    public function edit(Deck $deck): View
    {
        return view('admin.deck', ['deck' => $deck, 'slides' => $deck->slides()->with('images')->get()]);
    }

    public function update(Request $request, Deck $deck): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $deck->update([
            ...$data,
            'is_published' => $request->boolean('is_published'),
            'offers_pdf' => $request->boolean('offers_pdf'),
        ]);

        return back()->with('status', $deck->is_published ? 'Gespeichert. Alle Benutzer sehen die Folien.' : 'Gespeichert. Die Folien sehen nur Admins.');
    }

    public function destroy(Deck $deck, SlideImageStore $images): RedirectResponse
    {
        $files = SlideImage::whereIn('slide_id', $deck->slides()->pluck('id'))->pluck('file');
        $deck->delete();
        $images->prune($files);

        return redirect()->route('admin.decks.index')->with('status', "„{$deck->title}“ ist gelöscht.");
    }

    public function duplicate(Deck $deck): RedirectResponse
    {
        return redirect()->route('admin.decks.edit', $deck->duplicate())->with('status', 'Kopie angelegt. Sie ist noch ein Entwurf.');
    }

    public function import(Request $request, DeckTransfer $transfer): RedirectResponse
    {
        $request->validate([
            'file' => ['required_without:dropped', 'file', 'extensions:json'],
            'dropped' => ['nullable', 'string'],
        ], attributes: ['file' => 'Datei']);

        $path = $request->file('file')?->getRealPath() ?? $this->droppedFiles()[$request->input('dropped')] ?? null;
        abort_if($path === null, 404);

        try {
            $deck = $transfer->import($path);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', "Nichts eingespielt. {$exception->getMessage()}");
        }

        return redirect()->route('admin.decks.edit', $deck)
            ->with('status', "{$deck->slides()->count()} Folien eingespielt. Der Foliensatz ist noch ein Entwurf.");
    }

    public function export(Deck $deck, DeckTransfer $transfer): StreamedResponse
    {
        $json = json_encode($transfer->export($deck), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return response()->streamDownload(
            fn () => print ($json."\n"),
            'folien-'.(Str::slug($deck->title, language: 'de') ?: $deck->id).'-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    /** @return array<string, string> Dateiname => Pfad */
    private function droppedFiles(): array
    {
        $paths = glob(storage_path(self::DROP_FOLDER.'/*.json')) ?: [];

        return array_combine(array_map(basename(...), $paths), $paths);
    }
}
