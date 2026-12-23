<?php

namespace App\Services;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Um aviso entra no quadro quando o admin aprova ou quando mais da metade
 * dos moradores ativos aprova. O autor não vota nem entra na conta.
 */
class VotingService
{
    /** Morador ativo: não banido, da comunidade e com acesso nos últimos 30 dias. */
    public function eligibleVoters(Publication $publication): Builder
    {
        return User::query()
            ->where('active', true)
            ->where('last_seen_at', '>=', now()->subDays(Publication::ACTIVE_DAYS))
            ->where('users.id', '!=', $publication->user_id)
            ->whereHas('communities', fn ($q) => $q
                ->where('communities.id', $publication->community_id)
                ->where('community_user.role', 'morador'));
    }

    /** @return array{approvals: int, needed: int, eligible: int} */
    public function tally(Publication $publication): array
    {
        $eligible = $this->eligibleVoters($publication)->count();

        return [
            'approvals' => $publication->approvals()
                ->whereIn('user_id', $this->eligibleVoters($publication)->select('users.id'))
                ->count(),
            'needed' => intdiv($eligible, 2) + 1,
            'eligible' => $eligible,
        ];
    }

    /** Registra o voto (um por morador) e publica se passou da metade. */
    public function vote(Publication $publication, User $voter): bool
    {
        return DB::transaction(function () use ($publication, $voter) {
            $locked = Publication::whereKey($publication->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOpenForVoting()) {
                return false;
            }

            $locked->approvals()->firstOrCreate(['user_id' => $voter->id]);
            $tally = $this->tally($locked);

            if ($tally['approvals'] < $tally['needed']) {
                return false;
            }

            $this->approve($locked);

            return true;
        });
    }

    public function approve(Publication $publication): void
    {
        $publication->update(['status' => Publication::APPROVED, 'approved_at' => now()]);
    }

    public function reject(Publication $publication): void
    {
        $publication->update(['status' => Publication::REJECTED, 'approved_at' => null]);
    }

    /** Volta para votação sem os votos antigos: eles valiam para o texto anterior. */
    public function restart(Publication $publication): void
    {
        $publication->approvals()->delete();
        $publication->update([
            'status' => Publication::VOTING,
            'voting_started_at' => now(),
            'approved_at' => null,
        ]);
    }
}
