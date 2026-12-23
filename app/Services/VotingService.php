<?php

namespace App\Services;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Um aviso entra no quadro quando o admin aprova ou quando 3 moradores
 * aprovam. O autor não vota.
 */
class VotingService
{
    /** Quem pode aprovar: morador da comunidade, não banido, que não seja o autor. */
    public function eligibleVoters(Publication $publication): Builder
    {
        return User::query()
            ->where('active', true)
            ->where('users.id', '!=', $publication->user_id)
            ->whereHas('communities', fn ($q) => $q
                ->where('communities.id', $publication->community_id)
                ->where('community_user.role', 'morador'));
    }

    /** @return array{approvals: int, needed: int, eligible: int} */
    public function tally(Publication $publication): array
    {
        return [
            'approvals' => $publication->approvals()
                ->whereIn('user_id', $this->eligibleVoters($publication)->select('users.id'))
                ->count(),
            'needed' => Publication::APPROVALS_NEEDED,
            'eligible' => $this->eligibleVoters($publication)->count(),
        ];
    }

    /** Registra o voto (um por morador) e publica ao chegar no mínimo. */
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
        // Restaurado pelo síndico: as denúncias antigas não contam de novo.
        $publication->reports()->delete();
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
        $publication->reports()->delete();
        $publication->update([
            'status' => Publication::VOTING,
            'voting_started_at' => now(),
            'approved_at' => null,
        ]);
    }
}
