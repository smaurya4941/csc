<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\PrivateAdminResponse;
use App\Http\Middleware\PublicCacheHeaders;
use App\Http\Middleware\RequireJsonContent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // First-party SPA (Next.js) authentication via Sanctum cookies.
        $middleware->statefulApi();

        $middleware->alias([
            'public.cache' => PublicCacheHeaders::class,
            'json.only' => RequireJsonContent::class,
            'admin' => EnsureAdmin::class,
            'admin.private' => PrivateAdminResponse::class,
        ]);

        // Authorise before route-model binding so non-admins never learn which records exist.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureAdmin::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Always return JSON errors for API routes.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // Generic API 404/405 bodies: never echo model names, namespaces or routes.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Resource not found.'], 404);
            }
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Method not allowed.'], 405, ['Allow' => $e->getHeaders()['Allow'] ?? '']);
            }
        });
    })->create();
