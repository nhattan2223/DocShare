<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');                 // phía sau proxy của Render: nếu thiếu, link xác minh có chữ ký sẽ sai scheme
        $middleware->alias([
            'role'    => \App\Http\Middleware\EnsureRole::class,
            'student' => \App\Http\Middleware\RedirectStaffFromStudentArea::class,
        ]);
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureActive::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Link xác minh hết hạn: chuyển về trang gửi lại thay vì trang 403
        $exceptions->render(function (\Illuminate\Routing\Exceptions\InvalidSignatureException $e, $request) {
            return redirect()->route('verification.notice')
                ->withErrors(['email' => 'Link đã hết hạn, hãy nhập email để nhận link mới.']);
        });
    })->create();
