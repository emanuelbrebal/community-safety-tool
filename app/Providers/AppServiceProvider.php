<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Inertia::share([
            // Quem está logado, para a navegação ser a mesma em toda tela.
            'viewer' => function () {
                $user = Auth::user();

                return $user ? [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'profile_picture' => $user->profile_picture,
                    'admin' => $user->communities()->wherePivot('role', 'admin')->exists(),
                ] : null;
            },
            'flash' => function () {
                return [
                    'success' => session('success'),
                    'error' => session('error'),
                ];
            },
        ]);
    }
}
