<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureCompany;
use App\Http\Middleware\EnsureRole;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway (y otros PaaS) terminan el HTTPS en su proxy: confiar en sus
        // cabeceras X-Forwarded-* para que las URLs de CSS y formularios salgan en https.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureActiveUser::class,
            'company' => EnsureCompany::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // La API responde siempre en JSON, con mensajes en español y sin nombres internos de clases.
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());
        $exceptions->render(function (AuthenticationException $e, Request $r) {
            return $r->is('api/*') ? response()->json(['message' => 'Falta un token válido. Inicia sesión en /api/v1/login.'], 401) : null;
        });
        $exceptions->render(function (ValidationException $e, Request $r) {
            return $r->is('api/*') ? response()->json(['message' => 'Los datos enviados no son válidos.', 'errors' => $e->errors()], 422) : null;
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $r) {
            $message = [
                404 => 'Recurso no encontrado.',
                405 => 'Método HTTP no permitido en esta ruta.',
                429 => 'Demasiadas solicitudes. Espera un momento antes de reintentar.',
            ][$e->getStatusCode()] ?? null;

            return $r->is('api/*') && $message ? response()->json(['message' => $message], $e->getStatusCode(), $e->getHeaders()) : null;
        });
    })->create();
