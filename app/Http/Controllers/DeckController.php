<?php

namespace App\Http\Controllers;

use App\Models\Deck;
use App\Models\SlideImage;
use App\Support\SlideImageStore;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DeckController extends Controller
{
    public function index(): View
    {
        return view('decks.index', [
            'decks' => Deck::where('is_published', true)->withCount('slides')->orderBy('title')->get(),
        ]);
    }

    public function show(Request $request, Deck $deck): View
    {
        abort_unless($deck->isVisibleTo($request->user()), 404);

        return view('decks.show', ['deck' => $deck, 'slides' => $deck->slides()->with('images')->get()]);
    }

    /** Die Bilder liegen außerhalb von public, damit Entwürfe nur Admins und Folien nur Angemeldete sehen. */
    public function image(Request $request, SlideImage $image, SlideImageStore $store): BinaryFileResponse
    {
        abort_unless($image->slide->deck->isVisibleTo($request->user()), 404);
        abort_unless($path = $store->absolutePath($image->file), 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=604800', 'X-Content-Type-Options' => 'nosniff']);
    }
}
