<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\View\View;

/** Zeigt die veröffentlichten Versionen aus der CHANGELOG.md. */
class ReleaseNotesController extends Controller
{
    public function __invoke(): View
    {
        $sections = preg_split('/^(?=## )/m', file_get_contents(base_path('CHANGELOG.md')));

        // Vor der ersten Version stehen nur der Titel und die gesammelten, noch nicht veröffentlichten Änderungen
        $released = array_filter($sections, fn (string $section) => preg_match('/^## \d/', $section));

        return view('release-notes', ['notes' => Str::markdown(implode($released), ['html_input' => 'escape'])]);
    }
}
