<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BundledTasks;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

/** Neue Aufgaben, die mit einem Update gekommen sind */
class BundledTaskController extends Controller
{
    public function store(BundledTasks $bundled): RedirectResponse
    {
        $drafts = $bundled->available()->where('draft', true)->count();
        try {
            $created = $bundled->import();
        } catch (InvalidArgumentException $exception) {
            return redirect()->route('admin.dashboard')->with('error', "Nichts eingespielt. {$exception->getMessage()}");
        }

        return redirect()->route('admin.dashboard')->with('status', match ($created) {
            0 => 'Es gibt keine neuen Aufgaben.',
            1 => '1 Aufgabe eingespielt.',
            default => "{$created} Aufgaben eingespielt.",
        }.($created > 0 && $drafts > 0 ? " Entwürfe darunter: {$drafts}. Benutzer sehen sie erst, wenn du sie veröffentlichst." : ''));
    }

    public function destroy(BundledTasks $bundled): RedirectResponse
    {
        $bundled->dismiss();

        return redirect()->route('admin.dashboard')->with('status', 'Hinweis ausgeblendet. Einspielen kannst du die Aufgaben weiterhin unter „Import und Export“.');
    }
}
