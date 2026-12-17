<?php

use App\Modules\Core\Data\Ledger;
use App\Modules\Core\Http\LoadSettings;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [LoadSettings::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Penolakan akses masuk jejak audit (PRD bagian 9)
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->user()) {
                Ledger::audit('tolak_akses', null, null, $request->method().' /'.ltrim($request->path(), '/'));
            }
        });
    })->create();
