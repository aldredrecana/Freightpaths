<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\EndClosedSessions;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
                $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Railway (and most hosts) put a proxy in front of the app that handles HTTPS.
        // Trusting it lets Laravel know the visitor is on https, so links, CSS and forms use https too.
        $middleware->trustProxies(at: '*');
        
        // Safe browser headers on every page and API response (OWASP A02).
        $middleware->append(SecurityHeaders::class);

        
        // Sign staff out if every FreightPath tab was closed (see EndClosedSessions).
        $middleware->web(append: [EndClosedSessions::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') ||
                $request->expectsJson(),
        );
    })
    ->create();
