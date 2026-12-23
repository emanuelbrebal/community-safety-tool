<?php

namespace App\Services;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Um aviso publicado sai do quadro quando metade + 1 dos moradores ativos denuncia,
 * com piso de 3: remover não pode ser mais fácil que publicar.
 */
class ReportService
{
    /** Morador ativo: não banido, da comunidade, com acesso nos últimos 30 dias, fora o autor. */
    public function activeResidents(Publication $publication): Builder
    {
        return app(VotingService::class)->eligibleVoters($publication)
            ->where('last_seen_at', '>=', now()->subDays(Publication::ACTIVE_DAYS));
    }

    public function needed(Publication $publication): int
    {
        return max(Publication::MIN_REPORTS, intdiv($this->activeResidents($publication)->count(), 2) + 1);
    }

    /** Só valem denúncias de quem continua sendo morador ativo. */
    public function count(Publication $publication): int
    {
        return $publication->reports()
            ->whereIn('user_id', $this->activeResidents($publication)->select('users.id'))
            ->count();
    }

    /** Registra a denúncia (uma por morador) e remove se chegou ao mínimo. */
    public function report(Publication $publication, User $reporter): bool
    {
        return DB::transaction(function () use ($publication, $reporter) {
            $locked = Publication::whereKey($publication->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Publication::APPROVED) {
                return false;
            }

            $locked->reports()->firstOrCreate(['user_id' => $reporter->id]);

            if ($this->count($locked) < $this->needed($locked)) {
                return false;
            }

            $locked->update(['status' => Publication::REMOVED, 'approved_at' => null]);

            return true;
        });
    }
}
