<?php

use App\Http\Middleware\DemoSandboxMiddleware;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Runs after the session is available but before route auth checks so
        // static exports can render /login and /admin without a PHP session.
        $middleware->appendToGroup('web', DemoSandboxMiddleware::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, DemoSandboxMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
