<?php

use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($isApi);

        $json = fn (string $message, int $status, mixed $data = null) => response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $status);

        $exceptions->render(function (ValidationException $e, Request $request) use ($isApi, $json) {
            if ($isApi($request)) {
                return $json(collect($e->errors())->flatten()->first() ?? 'Data tidak valid', 422, ['errors' => $e->errors()]);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApi, $json) {
            if ($isApi($request)) {
                return $json('Belum login atau token tidak valid', 401);
            }
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($isApi, $json) {
            if ($isApi($request)) {
                return $json('Akses ditolak', 403);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($isApi, $json) {
            if ($isApi($request)) {
                $message = $e->getPrevious() instanceof ModelNotFoundException
                    ? 'Data tidak ditemukan'
                    : 'Endpoint tidak ditemukan';

                return $json($message, 404);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($isApi, $json) {
            if ($isApi($request)) {
                return $json($e->getMessage() ?: 'Terjadi kesalahan', $e->getStatusCode());
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($isApi, $json) {
            if ($isApi($request)) {
                return config('app.debug')
                    ? $json($e->getMessage(), 500, ['exception' => $e::class, 'file' => $e->getFile(), 'line' => $e->getLine()])
                    : $json('Terjadi kesalahan pada server', 500);
            }
        });
    })->create();
