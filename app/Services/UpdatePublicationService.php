<?php

namespace App\Services;

use App\Models\Publication;
use App\Models\PublicationMedia;
use App\Models\PublicationAddress;
use Carbon\Carbon;
use Illuminate\Http\Request;


class UpdatePublicationService
{
    private $publicationService;

    public function __construct(PublicationService $publication_service)
    {
        $this->publicationService = $publication_service;
    }

    public function updatePublication(Request $request, $id)
    {
        $publication = $this->publicationService->getPublicationById($id);

        $publication->update([
            'title' => $request->title,
            'message' => $request->message,
            'anonymous' => $request->anonymous,
            'incident_date' => $request->incident_date,
            'incident_time' => $request->incident_time,
        ]);

        $this->updatePublicationAddress($request, $publication);

        $this->updatePublicationMedia($request, $publication);

        // Texto novo de morador volta para votação; edição do admin mantém o que já está aprovado.
        $byAdmin = $request->user()->isAdminOf((int) $publication->community_id);
        if (! $byAdmin || $publication->status !== Publication::APPROVED) {
            app(VotingService::class)->restart($publication);
        }

        return $publication;
    }

    public function updatePublicationAddress(Request $request, Publication $publication)
    {
        return PublicationAddress::updateOrCreate(
            ['publication_id' => $publication->id],
            [
                'public_place' => $request->public_place,
                'number' => $request->number,
                'complement' => $request->complement,
            ]
        );
    }

    public function updatepublicationMedia(Request $request, Publication $publication) {
        
        $publication_media = $this->getPublicationMedia($publication);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('img', 'media');

            if ($publication_media === null) {
                $publication_media = PublicationMedia::create([
                    'publication_id' => $publication->id,
                    'path' => $path,
                ]);
            } else {
                $publication_media->update(['path' => $path]);
            }
        }

        return $publication_media;
    }

    public function getPublicationId(Publication $publication){
        return $publication->id;
    }

    public function getPublicationAddress(Publication $publication) {
        $publication_id = $this->getPublicationId($publication);
        return $publication_address = PublicationAddress::where('publication_id', $publication_id)->first();
    }
    public function getPublicationMedia(Publication $publication) {
        $publication_id = $this->getPublicationId($publication);
        return $publication_media = PublicationMedia::where('publication_id', $publication_id)->first();
    }
}
