<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserPolicy
{
    /** Usuário banido não age em nada. */
    public function before(User $user): ?bool
    {
        return $user->active ? null : false;
    }

    /** Listagem de membros: só quem é admin de alguma comunidade. */
    public function viewAny(User $user): bool
    {
        return $user->communities()->wherePivot('role', 'admin')->exists();
    }

    /** O próprio usuário, ou admin de uma comunidade da qual o alvo participa. */
    public function update(User $user, User $target): bool
    {
        return $user->id === $target->id || $this->adminsTargetCommunity($user, $target);
    }

    /** Banir/desbanir: admin da comunidade do alvo; ninguém age sobre si mesmo. */
    public function ban(User $user, User $target): bool
    {
        return $user->id !== $target->id && $this->adminsTargetCommunity($user, $target);
    }

    private function adminsTargetCommunity(User $user, User $target): bool
    {
        return DB::table('community_user as actor')
            ->join('community_user as alvo', 'alvo.community_id', '=', 'actor.community_id')
            ->where('actor.user_id', $user->id)
            ->where('actor.role', 'admin')
            ->where('alvo.user_id', $target->id)
            ->exists();
    }
}
