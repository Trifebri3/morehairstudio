<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(base_path('routes/booking.php'));

            Route::middleware('web')
                ->group(base_path('routes/tablet.php'));

            Route::middleware(['web', 'auth'])
                ->group(base_path('routes/admin.php'));

            Route::middleware(['web', 'auth'])
                ->group(base_path('routes/outlet.php'));

            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SecurityAuditMiddleware::class,
            \App\Http\Middleware\TrackVisits::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Automatically notify IT alert email (trygaming303@gmail.com) on unexpected 500/fatal server exceptions
        $exceptions->report(function (\Throwable $e): void {
            if (
                $e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Illuminate\Auth\Access\AuthorizationException
                || $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                || ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface && $e->getStatusCode() < 500)
            ) {
                return;
            }

            try {
                $req = request();
                \App\Services\ItReportAndAlertService::sendIncidentAlert(
                    'unhandled_server_exception',
                    'critical',
                    'Unhandled Exception: ' . class_basename($e),
                    [
                        'Exception' => get_class($e),
                        'Pesan Error' => \Illuminate\Support\Str::limit($e->getMessage(), 300),
                        'Lokasi Kode' => basename($e->getFile()) . ':' . $e->getLine(),
                        'URL' => $req ? ($req->method() . ' ' . \Illuminate\Support\Str::limit($req->fullUrl(), 220)) : 'CLI / Cron',
                        'IP' => $req ? ($req->ip() ?: '-') : 'CLI',
                    ],
                    'exc_' . get_class($e) . '_' . basename($e->getFile()) . '_' . $e->getLine()
                );
            } catch (\Throwable $ignored) {
                // Never break exception handling
            }
        });
    })->create();
