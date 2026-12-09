<?php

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
        $middleware->alias([
            'account' => \App\Http\Middleware\EnsureAccountType::class,
            'permission' => \App\Http\Middleware\EnsurePermission::class,
            'usable' => \App\Http\Middleware\EnsureAccountUsable::class,
        ]);
        // staging / live (APP_URL https): every route, pages and /up alike, is redirected to https (see the class)
        $middleware->append(\App\Http\Middleware\ForceHttps::class);
        // every web page: no iframes on other sites, no URL leaks to other sites (see the class)
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);
        // every web request (pages, buttons, the 1-second sync): at most 600 a minute per person, so nobody can hammer the server (2026-11-25)
        $middleware->web(append: [\Illuminate\Routing\Middleware\ThrottleRequests::class.':web']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
