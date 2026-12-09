<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\TransformResponse::class);
        $middleware->trimStrings(except: [
            'current_password',
            'password',
            'confirmpassword',
        ]);
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            return $request->is('api/*') ? null : '/';
        });
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'active' => \App\Http\Middleware\EnsureAccountIsActive::class,
        ]);
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\CheckRole::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Mọi route /api/* luôn trả lỗi dạng JSON (422, 401, 403, 404...) thay vì redirect,
        // kể cả khi client không gửi header "Accept: application/json".
        $exceptions->shouldRenderJsonWhen(function ($request, \Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
