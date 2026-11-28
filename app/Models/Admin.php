<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

/**
 * Visão de compatibilidade: um administrador é um User com papel `admin` em
 * alguma comunidade (tabela community_user). Existe só para o guard `admin`
 * continuar funcionando até a issue F1-06 (guard único + Policies).
 */
class Admin extends User
{
    protected $table = 'users';

    protected static function booted(): void
    {
        static::addGlobalScope('admin', function (Builder $query) {
            $query->whereIn('users.id', function ($sub) {
                $sub->select('user_id')->from('community_user')->where('role', 'admin');
            });
        });
    }

    /** Comunidade em que este usuário é admin. */
    public function getCommunityIdAttribute(): ?int
    {
        $id = $this->communities()->wherePivot('role', 'admin')->value('communities.id');

        return $id === null ? null : (int) $id;
    }

    public function community(): HasOneThrough
    {
        return $this->hasOneThrough(
            Community::class,
            CommunityUser::class,
            'user_id',
            'id',
            'id',
            'community_id'
        )->where('community_user.role', 'admin');
    }
}
