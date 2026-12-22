<?php

namespace App\Services;

use App\Models\Community;
use App\Models\User;

class RegisterService
{
    /**
     * Cria o morador e o vincula à comunidade do código de convite.
     *
     * @param  array{first_name: string, surname: string, email: string, password: string, invite_code: string}  $data
     */
    public function createUser(array $data): User
    {
        $community = Community::where('invite_code', $data['invite_code'])->where('active', true)->firstOrFail();

        $user = User::create([
            'first_name' => $data['first_name'],
            'surname' => $data['surname'],
            'email' => $data['email'],
            'password' => $data['password'], // hash pelo cast do model
            'profile_picture' => 'img/profile-picture-placeholder.png',
            'terms_accepted_at' => now(),
        ]);

        $user->communities()->attach($community->id, ['role' => 'morador']);

        return $user;
    }
}
