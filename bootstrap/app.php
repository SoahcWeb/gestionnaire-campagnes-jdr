<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($request->expectsJson() && ($response->getStatusCode() >= 500 || $exception instanceof HttpExceptionInterface)
                && $request->routeIs('campaigns.generate', 'campaigns.*.generate', 'campaigns.npcs.generate-sheet')) {
                $message = $exception instanceof HttpExceptionInterface
                    ? $exception->getMessage()
                    : 'La génération IA a échoué. Réessayez ou continuez en mode manuel.';

                return response()->json(['message' => $message], $response->getStatusCode());
            }

            if ($response->getStatusCode() === 403
                && ! $request->expectsJson()
                && $request->routeIs('dashboard', 'campaigns.*')) {
                return Inertia::render('Campaigns/Forbidden')->toResponse($request)->setStatusCode(403);
            }

            return $response;
        });
    })->create();
