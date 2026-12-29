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
        // Atrás do proxy do provedor: sem isso as URLs saem em http.
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            // Antes dos outros: é ele que leva os erros de validação aos formulários.
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\RegistraUltimoAcesso::class,
            \App\Http\Middleware\RestricoesDaDemo::class,
        ]);

        // Visitante vai para o login; quem já está logado não volta às telas de login/cadastro.
        $middleware->redirectGuestsTo(fn () => route('redirectLoginUser'));
        $middleware->redirectUsersTo(fn () => route('redirectHome'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
