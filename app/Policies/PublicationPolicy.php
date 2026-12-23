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
        return $publication->status === Publication::APPROVED
            && $user->isAdminOf((int) $publication->community_id);
    }

    /** Voto de morador: nunca no próprio aviso. O admin aprova direto, não vota. */
    public function vote(User $user, Publication $publication): bool
    {
        return (int) $publication->user_id !== $user->id
            && $publication->isOpenForVoting()
            && $user->communities()
                ->where('communities.id', $publication->community_id)
                ->wherePivot('role', 'morador')
                ->exists();
    }

    /** Denúncia de morador em aviso publicado: nunca no próprio. */
    public function report(User $user, Publication $publication): bool
    {
        return (int) $publication->user_id !== $user->id
            && $publication->active
            && $publication->status === Publication::APPROVED
            && $user->communities()
                ->where('communities.id', $publication->community_id)
                ->wherePivot('role', 'morador')
                ->exists();
    }

    public function approve(User $user, Publication $publication): bool
    {
        return $publication->active
            && $publication->status !== Publication::APPROVED
            && $user->isAdminOf((int) $publication->community_id);
    }

    public function reject(User $user, Publication $publication): bool
    {
        return $publication->status === Publication::VOTING
            && $user->isAdminOf((int) $publication->community_id);
    }

    private function ownerOrCommunityAdmin(User $user, Publication $publication): bool
    {
        return (int) $publication->user_id === $user->id
            || $user->isAdminOf((int) $publication->community_id);
    }
}
