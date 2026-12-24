<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\TaskExporter;
use App\Support\TaskImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Aufgaben als JSON-Dateien hoch- und herunterladen */
class TransferController extends Controller
{
    public function show(): View
    {
        return view('admin.transfer', [
            'categories' => Category::withCount('tasks')->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function import(Request $request, TaskImporter $importer): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'extensions:json', 'max:500'],
        ], attributes: ['files' => 'Dateien', 'files.*' => 'Datei']);

        $results = [];
        foreach ($request->file('files') as $file) {
            $name = $file->getClientOriginalName();
            try {
                $results[] = ['file' => $name, 'error' => null, ...$importer->import($file->getRealPath())];
            } catch (InvalidArgumentException $exception) {
                $results[] = ['file' => $name, 'error' => $exception->getMessage()];
            }
        }

        return redirect()->route('admin.transfer.show')->with('importResults', $results);
    }

    public function exportAll(TaskExporter $exporter): StreamedResponse
    {
        $categories = Category::with('tasks')->orderBy('position')->orderBy('name')->get();

        return $this->download($categories->map($exporter->category(...))->all(), 'alle-aufgaben');
    }

    public function export(Category $category, TaskExporter $exporter): StreamedResponse
    {
        $name = Str::slug($category->name, language: 'de') ?: "kategorie-{$category->id}";

        return $this->download($exporter->category($category), $name);
    }

    /** @param  array<mixed>  $data */
    private function download(array $data, string $name): StreamedResponse
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return response()->streamDownload(
            fn () => print ($json."\n"),
            $name.'-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json'],
        );
    }
}
