<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginService
{
    public function authenticate(Request $request)
    {
        $credentials = $request->only(['email', 'password']);

        // Usuário banido (active = false) não entra.
        if (Auth::attempt($credentials + ['active' => true])) {
            $request->session()->regenerate();

            return redirect()->route('redirectHome')->with('success', 'Usuário autenticado com sucesso!');
        }

        return back()->with('error', 'Informação(ões) incorreta(as)')->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('redirectLoginUser')->with('success', 'Usuário deslogado com sucesso!');
    }
}
