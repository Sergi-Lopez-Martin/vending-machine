<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use VendingMachine\Application\Exception\UnacceptedCoin;
use VendingMachine\Domain\Exception\VendingMachineException;
use VendingMachine\Infrastructure\Http\ApiExceptionRenderer;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Business exceptions can only escape through the API, so they always
        // render as JSON. UnacceptedCoin needs its own registration: it is an
        // application-layer exception outside the domain hierarchy.
        $exceptions->render(fn (VendingMachineException $exception) => ApiExceptionRenderer::render($exception));
        $exceptions->render(fn (UnacceptedCoin $exception) => ApiExceptionRenderer::render($exception));
    })->create();
