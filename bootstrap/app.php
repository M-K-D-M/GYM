<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureSubscriptionSelected;
use App\Http\Middleware\EnsureGymOwner;
use App\Http\Middleware\EnsureGymClient;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Railway terminates HTTPS at its proxy. Trust forwarded headers so Laravel
        // builds secure URLs for forms, redirects, and Firebase callbacks.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'subscription.selected' => EnsureSubscriptionSelected::class,
            'gym.owner' => EnsureGymOwner::class,
            'gym.client' => EnsureGymClient::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
