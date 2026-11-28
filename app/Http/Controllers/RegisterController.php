<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Services\RegisterService;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    private $registerService;

    public function __construct(RegisterService $register_service)
    {
        $this->registerService = $register_service;
    }

    public function createRegister(RegisterRequest $request)
    {
        try {
            DB::beginTransaction();
            $this->registerService->createUser($request->validated());
            DB::commit();
            return redirect()->route('redirectLoginUser')->with('success', 'Cadastro realizado com sucesso! Faça login para continuar.');
        } catch (\Exception $e) {
            DB::rollback();
            report($e);
            return redirect()->back()->with('error', 'Erro ao cadastrar usuário!');
        }
    }
}
