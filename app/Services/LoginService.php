<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginService
{
     public function authenticate(Request $request)
    {
        $guard = $request->input('guard');
        $credentials = $request->only(['cpf', 'password']);

        if ($guard === 'admin') {
            $credentials = $request->only(['community_id', 'cpf', 'password']);
        }

        if ($guard === 'admin') {
            // Admin é um User com papel `admin` na comunidade informada (tabela community_user).
            $admin = Admin::where('cpf', $credentials['cpf'] ?? null)
                ->where('active', true)
                ->whereIn('users.id', function ($query) use ($credentials) {
                    $query->select('user_id')->from('community_user')
                        ->where('role', 'admin')
                        ->where('community_id', $credentials['community_id'] ?? null);
                })
                ->first();

            if ($admin && Hash::check($credentials['password'] ?? '', $admin->password)) {
                Auth::guard('admin')->login($admin);
                $request->session()->regenerate();

                return redirect()->route('redirectHome')->with('success', 'Administrador autenticado com sucesso!');
            }

            return back()->with('error', 'Informação(ões) incorreta(as)')->withInput();
        }

        if (Auth::guard($guard)->attempt($credentials)) {
            $request->session()->regenerate();
            $message = $guard === 'admin' ? 'Administrador autenticado com sucesso!' : 'Usuário autenticado com sucesso!';
            return redirect()->route('redirectHome')->with('success', $message);
        }

        return back()->with('error', 'Informação(ões) incorreta(as)')->withInput();
    }




    public function logout(Request $request)
    {
        $rota = 'redirectLoginUser';

        if (Auth::guard('admin')->check()) {
            $rota = 'redirectLoginAdmin';
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($rota)->with('success', 'Usuário deslogado com sucesso!');
    }
}
