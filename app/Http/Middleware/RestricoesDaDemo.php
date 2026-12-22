<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Com APP_DEMO=true a instalação é pública: sem upload (o disco é temporário),
 * sem cadastro, e as duas contas de entrada não podem ser banidas
 * (e-mail e senha delas já são preservados pelos services).
 */
class RestricoesDaDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.demo')) {
            return $next($request);
        }

        $bloqueio = match (true) {
            count($request->allFiles()) > 0 => 'Na demonstração o envio de imagens fica desligado.',
            $request->routeIs('createRegister') => 'Na demonstração o cadastro fica desligado. Entre pelos botões da página inicial.',
            $this->baneContaDeEntrada($request) => 'Na demonstração esta conta não pode ser banida.',
            default => null,
        };

        return $bloqueio === null ? $next($request) : redirect()->back()->with('error', $bloqueio);
    }

    private function baneContaDeEntrada(Request $request): bool
    {
        $user = $request->route('user');

        return $request->routeIs('banUser', 'deactivateAdmin')
            && $user instanceof User
            && in_array($user->email, [DemoSeeder::EMAIL_MORADOR, DemoSeeder::EMAIL_SINDICO], true);
    }
}
