<?php

use App\Http\Middleware\LogViewPassword;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 排除所有路径的CSRF验证，让catch-all路由可以接收外部请求
        $middleware->validateCsrfTokens(except: [
            '*',
        ]);

        // 信任所有反向代理，使Nginx HTTPS终止后的请求能正确识别为https
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'log.password' => LogViewPassword::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->expectsJson(),
        );
    })->create();
