<?php

namespace App\Http\Resources;

use App\Models\Publication;
use App\Models\User;
use App\Services\ReportService;
use App\Services\VotingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Regras de anonimato:
 * - publicação anônima: o autor só é enviado ao admin da mesma comunidade;
 * - o próprio autor recebe `is_mine = true`, mas nunca o objeto do autor anônimo;
 * - nunca se serializa o model User inteiro.
 */
class PublicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = Auth::user();

        $viewerIsCommunityAdmin = $viewer !== null && $viewer->isAdminOf((int) $this->community_id);
        $isMine = $viewer !== null && (int) $viewer->id === (int) $this->user_id;

        $showAuthor = ! $this->anonymous || $viewerIsCommunityAdmin;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'community_id' => $this->community_id,
            'anonymous' => (bool) $this->anonymous,
            'active' => (bool) $this->active,
            'solved' => (bool) $this->solved,
            'status' => $this->resource->isExpired() ? 'expirado' : $this->status,
            // Só o placar: quem votou nunca sai do servidor.
            'voting' => $this->status === Publication::APPROVED ? null : $this->voting($viewer),
            'can_report' => $viewer !== null && $viewer->can('report', $this->resource),
            'has_reported' => $viewer !== null && $this->resource->reports()->where('user_id', $viewer->id)->exists(),
            // Placar das denúncias só para o admin; quem denunciou nunca sai do servidor.
            'reports' => $viewerIsCommunityAdmin ? app(ReportService::class)->count($this->resource) : null,
            'incident_date' => $this->incident_date,
            'incident_time' => $this->incident_time,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'is_mine' => $isMine,
            'can_manage' => $isMine || $viewerIsCommunityAdmin,
            'author' => $showAuthor && $this->relationLoaded('user') && $this->user
                ? (new AuthorResource($this->user))->resolve($request)
                : null,
            'incident' => $this->whenLoaded('incident', fn () => $this->incident ? [
                'id' => $this->incident->id,
                'incident' => $this->incident->incident,
                'description' => $this->incident->description,
            ] : null),
            'urgency' => $this->whenLoaded('urgency', fn () => $this->urgency ? [
                'id' => $this->urgency->id,
                'urgency' => $this->urgency->urgency,
                'color' => $this->urgency->color,
            ] : null),
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($m) => [
                'id' => $m->id,
                'path' => $m->path,
                'url' => Storage::disk('media')->url(ltrim($m->path, '/')),
            ])->values()),
            'address' => $this->whenLoaded('address', fn () => $this->address ? [
                'public_place' => $this->address->public_place,
                'number' => $this->address->number,
                'complement' => $this->address->complement,
            ] : null),
        ];
    }

    private function voting(?User $viewer): array
    {
        $tally = app(VotingService::class)->tally($this->resource);

        return [
            'approvals' => $tally['approvals'],
            'needed' => $tally['needed'],
            'eligible' => $tally['eligible'],
            'ends_at' => $this->resource->votingEndsAt(),
            'has_voted' => $viewer !== null && $this->resource->approvals()->where('user_id', $viewer->id)->exists(),
            'can_vote' => $viewer !== null && $viewer->can('vote', $this->resource),
            'can_approve' => $viewer !== null && $viewer->can('approve', $this->resource),
            'can_reject' => $viewer !== null && $viewer->can('reject', $this->resource),
        ];
    }
}
