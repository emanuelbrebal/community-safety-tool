<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminService
{
    public function updateAdmin(Request $request, $id)
    {
        $admin = $this->getAdmin($id);

        $password = $admin->password;

        // Contas de demonstração não trocam senha nem e-mail.
        if ($request->password && ! $admin->is_demo) {
            $password = Hash::make($request->password);
        }

        $path = $admin->profile_picture;
        if ($request->hasFile('profile_picture')) {
            $path = $request->file('profile_picture')->store('img', 'media');
        }

        return $admin->update([
            'first_name' => $request->first_name,
            'surname' => $request->surname,
            'email' => $admin->is_demo ? $admin->email : $request->email,
            'mobile_number' => $request->mobile_number,
            'password' => $password,
            'profile_picture' => $path
        ]);
    }

    public function deactivateAdmin($id)
    {
        $admin = $this->getAdmin($id);
        if ($admin->active) {
            $admin->update([
                'active' => false
            ]);

            return;
        }
        return back()->with('error', 'Administrador já está desativado!');
    }

    public function reactivateAdmin($id)
    {
        $admin = $this->getAdmin($id);
        if (!$admin->active) {
            $admin->update([
                'active' => true
            ]);

            return;
        }
        return back()->with('error', 'Administrador já está ativado!');
    }

    public function getAdmin($id)
    {
        return User::findOrFail($id);
    }
}
