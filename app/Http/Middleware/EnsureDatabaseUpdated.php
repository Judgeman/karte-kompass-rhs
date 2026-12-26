<?php

namespace App\Http\Middleware;

use App\Support\DatabaseUpdate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hält die App an, solange die Datenbank nicht zur hochgeladenen Version passt. */
class EnsureDatabaseUpdated
{
    public function __construct(private readonly DatabaseUpdate $update) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Die Einrichtung bleibt offen, sonst könnte ohne Admin-Konto niemand die Datenbank aktualisieren
        if ($request->is('einrichtung', 'anmelden', 'abmelden', 'admin/aktualisieren', 'admin/aktualisieren/abschluss') || $this->update->pending() === []) {
            return $next($request);
        }

        return $request->user()?->is_admin
            ? redirect()->route('admin.update.show')
            : response()->view('updating', status: 503);
    }
}
