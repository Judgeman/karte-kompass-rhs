<?php

use App\Http\Middleware\EnsureDatabaseUpdated;
use App\Support\FileSwap;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Diesen Cookie liest FileSwap, bevor Laravel startet
        $middleware->encryptCookies(except: [FileSwap::COOKIE]);
        $middleware->redirectUsersTo('/kategorien');
        $middleware->web(append: EnsureDatabaseUpdated::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
