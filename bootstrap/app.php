<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Http\Middleware\RedirectStaffToOwnZone;
use App\Http\Middleware\SetLocale;
use App\Services\Exceptions\EventPassException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Vercel melayani app di belakang proxy: header x-forwarded-proto/host
        // menentukan skema URL asli. Tanpa ini url() menghasilkan http:// di production.
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [SetLocale::class]);
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'staff-only' => EnsureUserIsStaff::class,
            'organizer-zone' => RedirectStaffToOwnZone::class,
        ]);
        $middleware->validateCsrfTokens(except: ['api/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (EventPassException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'state' => $e->state(),
                    'message' => $e->publicMessage(),
                ], $e->statusCode());
            }

            return back()->with('error', $e->publicMessage());
        });
    })->create();
