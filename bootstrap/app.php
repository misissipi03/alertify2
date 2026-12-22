<?php

use App\Http\Middleware\AdminMiddleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['admin' => AdminMiddleware::class]);

        $middleware->validateCsrfTokens(except: [
            'api/*', // <-- exclude this route
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            $previous = $e->getPrevious();

            if ($request->is('api/*') && $previous instanceof ModelNotFoundException) {
                return response()->json(['message' => class_basename($previous->getModel()).' not found'], 404);
            }
        });

        // Every API response, errors included, carries a "success" flag.
        $exceptions->respond(function ($response, Throwable $e, Request $request) {
            if ($request->is('api/*') && $response instanceof JsonResponse) {
                $response->setData(['success' => false] + $response->getData(true));
            }

            return $response;
        });
    })->create();
