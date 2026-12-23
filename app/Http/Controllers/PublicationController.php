<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Http\Controllers\Controller;
use App\Models\PublicationAddress;
use App\Models\PublicationMedia;
use App\Services\PublicationService;
use App\Services\UpdatePublicationService;
use App\Http\Requests\StorePublicationRequest;
use App\Http\Requests\UpdatePublicationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PublicationController extends Controller
{

    private $publicationService;
    private $updatePublicationService;

    public function __construct(PublicationService $publication_service, UpdatePublicationService $update_publication_service)
    {
        $this->publicationService = $publication_service;
        $this->updatePublicationService = $update_publication_service;
    }

    public function createPublication(StorePublicationRequest $request)
    {
        try {
            DB::beginTransaction();
            $publication = $this->publicationService->createPublication($request);
            DB::commit();
            return redirect()->route('redirectHome')->with('success', $publication->status === Publication::APPROVED
                ? 'Publicação criada com sucesso!'
                : 'Aviso enviado. Ele entra no quadro depois de aprovado.');
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return redirect()->back()->with('error', 'Algum erro aconteceu ao criar a publicação!');
        };
    }

    public function updatePublication(UpdatePublicationRequest $request, Publication $publication)
    {
        try {
            DB::beginTransaction();
            $this->updatePublicationService->updatePublication($request, $publication->id);
            DB::commit();
            return redirect()->route('redirectHome')->with('success', 'Publicação editada com sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return redirect()->back()->with('error', 'Algum erro aconteceu ao editar a publicação!');
        };
    }

    public function deactivatePublication(Publication $publication)
    {
        try {
            DB::beginTransaction();
            $this->publicationService->deactivatePublication($publication->id);
            DB::commit();
            return back()->with('success', 'Publicação desativada com sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Algum erro aconteceu ao tentar desativar a publicação!');
        };
    }


    public function reactivatePublication(Publication $publication)
    {
        try {
            DB::beginTransaction();
            $this->publicationService->reactivatePublication($publication->id);
            DB::commit();
            return back()->with('success', 'Publicação ativada com sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Algum erro aconteceu ao criar a desativar a publicação!');
        };
    }

    public function contactAuthorities(Publication $publication)
    {
        try {
            DB::beginTransaction();
            $this->publicationService->contactAuthorities($publication->id);
            DB::commit();
            return back()->with('success', 'Publicação resolvida com sucesso! Aguarde as ações das Autoridades!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Publicação já foi resolvida! Aguarde as ações das Autoridades!');
        };
    }

}
