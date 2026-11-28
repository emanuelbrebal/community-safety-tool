<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    private const PERFIS = [
        'morador' => DemoSeeder::EMAIL_MORADOR,
        'sindico' => DemoSeeder::EMAIL_SINDICO,
    ];

    public function login(Request $request, string $perfil)
    {
        abort_unless(config('app.demo'), 404);
        abort_unless(isset(self::PERFIS[$perfil]), 404);

        $user = User::where('email', self::PERFIS[$perfil])->where('is_demo', true)->first();
        abort_if($user === null, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('redirectHome');
    }
}
