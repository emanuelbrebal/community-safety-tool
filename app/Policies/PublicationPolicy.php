<?php

namespace App\Policies;

use App\Models\Publication;
use App\Models\User;

class PublicationPolicy
{
    /** Usuário banido não age em nada. */
    public function before(User $user): ?bool
    {
        return $user->active ? null : false;
    }

    public function update(User $user, Publication $publication): bool
    {
        return $this->ownerOrCommunityAdmin($user, $publication);
    }

    public function deactivate(User $user, Publication $publication): bool
    {
        return $this->ownerOrCommunityAdmin($user, $publication);
    }

    public function reactivate(User $user, Publication $publication): bool
    {
        return $this->ownerOrCommunityAdmin($user, $publication);
    }

    /** Marcar como resolvida / acionar autoridades: moderação da comunidade. */
    public function changeStatus(User $user, Publication $publication): bool
    {
        return $user->isAdminOf((int) $publication->community_id);
    }

    private function ownerOrCommunityAdmin(User $user, Publication $publication): bool
    {
        return (int) $publication->user_id === $user->id
            || $user->isAdminOf((int) $publication->community_id);
    }
}
