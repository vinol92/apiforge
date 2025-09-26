<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {

        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->is('api/*')) {
                // Comprobar si la excepción es una de tipo HttpExceptionInterface
                if ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                    $statusCode = $exception->getStatusCode();

                    // Respuesta personalizada para 404
                    if ($statusCode === 404) {
                        return response()->json([
                            'message' => 'No se encontraron datos para esta busqueda.',
                            'error' => $exception->getMessage(),
                        ], 404);
                    }

                    // Respuesta personalizada para 401 (No autorizado)
                    if ($statusCode === 401) {
                        return response()->json([
                            'message' => 'No estás autorizado para acceder a esta ruta.',
                        ], 401);
                    }
                }

                // Comprobar si la excepción es de tipo AuthenticationException (no autenticado)
                if ($exception instanceof AuthenticationException) {
                    return response()->json([
                        'message' => 'No estás autenticado para acceder a esta ruta.',
                    ], 401);
                }
                return response()->json([
                    'message' => 'Ha ocurrido un error interno en el servidor.',
                    'error' => $exception->getMessage(),
                ], 500);
            }

            return null;
        });
    })->create();
