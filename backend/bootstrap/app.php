<?php

use App\Http\Middleware\ForceJson;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

// GHSA-84qc-g7hh-cwgg. Filament 3 needs the writer. Disable the unused
// spreadsheet readers until a compatible patched dependency is installed.
require_once __DIR__.'/disable-spreadsheet-readers.php';

// Merged from the Laravel skeleton's default bootstrap/app.php + phase7's
// bootstrap/app.php.example (API routing, security headers, forced JSON on
// API responses). This is the real, wired file — not an example to merge
// by hand.
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->replace(\Illuminate\Http\Middleware\TrustProxies::class, \App\Http\Middleware\TrustedProxies::class);

        $middleware->alias([
            'force.json' => ForceJson::class,
            'security.headers' => SecurityHeaders::class,
        ]);

        $middleware->append(SecurityHeaders::class);
        $middleware->prepend(\App\Http\Middleware\RequestSizeLimit::class);
        $middleware->api(append: [
            ForceJson::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
