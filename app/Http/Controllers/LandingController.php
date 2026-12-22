<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class LandingController extends Controller
{
    public function show()
    {
        if (Auth::check()) {
            return redirect()->route('redirectHome');
        }

        return view('landing');
    }
}
