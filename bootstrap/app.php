<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\SecurityHeaders;
use App\Support\SystemLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => route($request->is('giao-vien', 'giao-vien/*') ? 'teacher.login' : 'admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Lỗi thoát ra ngoài try/catch của controller (middleware, binding, lệnh artisan...) vẫn được ghi chi tiết.
        $exceptions->report(function (Throwable $e): void {
            if (! SystemLog::isExpected($e)) {
                SystemLog::exception($e);
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('v1/*')) {
                return null;
            }

            $error = ApiException::from($e);

            // Lỗi phát sinh ngoài controller chưa được ghi kèm request_id.
            if ($error !== $e) {
                $error->report();
            }

            return $error->toResponse();
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('thi-thu/api/*') || $request->expectsJson(),
        );
    })->create();
