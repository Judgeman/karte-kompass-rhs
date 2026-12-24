<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Führt zur Einrichtung, solange es keinen Admin gibt, und sperrt sie danach. */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        $isSetup = $request->is('einrichtung');

        if (User::where('is_admin', true)->exists()) {
            abort_if($isSetup, 404);

            return $next($request);
        }

        return $isSetup ? $next($request) : redirect()->route('setup');
    }
}
