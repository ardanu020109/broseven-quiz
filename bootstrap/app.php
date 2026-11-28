<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureAccountIsActive::class,
        ]);

        $middleware->redirectGuestsTo('/login');

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        // Pesan error API yang aman (tanpa nama model/ID) dan berbahasa Indonesia.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! ($request->is('api/*') || $request->expectsJson())) {
                return null;
            }

            $generic = fn (string $message) => $message === ''
                || str_starts_with($message, 'No query results')
                || str_starts_with($message, 'The route');

            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                $message = $generic($e->getMessage()) ? 'Data tidak ditemukan.' : $e->getMessage();

                return response()->json(['message' => $message], 404);
            }

            if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
                $message = $e->getMessage();

                if ($message === '' || $message === 'This action is unauthorized.') {
                    $message = 'Anda tidak memiliki akses ke data ini.';
                }

                return response()->json(['message' => $message], 403);
            }

            if ($e instanceof TokenMismatchException
                || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 419)) {
                return response()->json(
                    ['message' => 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.'],
                    419
                );
            }

            if ($e instanceof TooManyRequestsHttpException) {
                return response()->json(
                    ['message' => 'Terlalu banyak permintaan. Coba lagi sebentar lagi.'],
                    429,
                    $e->getHeaders()
                );
            }

            return null;
        });
    })->create();
