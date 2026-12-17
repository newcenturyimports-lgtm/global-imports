<?php

use App\Models\SiteEvent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: ['stripe/webhook', 'uber/webhook', 'log/client']);
        $middleware->alias(['owner' => \App\Http\Middleware\EnsureOwner::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Everything below also lands in the admin's Activity log, so a
        // problem a shopper hits can be read there instead of in cPanel.
        $exceptions->report(function (\Throwable $e) {
            SiteEvent::exception($e);
        });

        // A form left open too long (or a stale cached page) fails with
        // "Page expired". Laravel doesn't report it, but shoppers see it.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419) {
                SiteEvent::warning($request->routeIs('checkout.*') ? 'checkout' : 'server',
                    'A form was refused with "Page expired" (it was open too long, or the page was out of date). The shopper has to reload and try again.');
            }
        });

        // A checkout the shopper couldn't get past: which fields, and why.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->routeIs('checkout.start', 'checkout.delivery-quote')) {
                SiteEvent::warning('checkout', 'Checkout form not accepted: '.implode(' ', Arr::flatten($e->errors())), [
                    'fields' => array_keys($e->errors()),
                ]);
            }
        });
    })->create();
