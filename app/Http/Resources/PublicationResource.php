<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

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
        $admin = Auth::guard('admin')->user();
        $user = Auth::guard('users')->user();

        $viewerIsCommunityAdmin = $admin !== null
            && (int) $admin->community_id === (int) $this->community_id;

        // Com um admin logado, o id do usuário comum não é comparável (guards separados).
        $isMine = $admin === null
            && $user !== null
            && (string) $user->id === (string) $this->user_id;

        $showAuthor = ! $this->anonymous || $viewerIsCommunityAdmin;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'community_id' => $this->community_id,
            'anonymous' => (bool) $this->anonymous,
            'active' => (bool) $this->active,
            'solved' => (bool) $this->solved,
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
            ])->values()),
            'address' => $this->whenLoaded('address', fn () => $this->address ? [
                'public_place' => $this->address->public_place,
                'number' => $this->address->number,
                'complement' => $this->address->complement,
            ] : null),
        ];
    }
}
