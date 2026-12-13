<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up'
    )
    ->withMiddleware(function (Middleware $m) {
        // Middleware yang sudah ada
        $m->alias(['role' => RoleMiddleware::class]);
        $m->redirectGuestsTo('/');

        // Trust reverse proxies (Render, Cloudflare Tunnel, or localhost)
        $trusted = env('TRUSTED_PROXIES');
        $m->trustProxies(
            at: $trusted === '*' ? '*' : ($trusted ? explode(',', $trusted) : ['127.0.0.1', '::1']),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $e) {})
    ->create();
