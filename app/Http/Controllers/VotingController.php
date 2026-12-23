<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Services\ReportService;
use App\Services\VotingService;
use Illuminate\Http\Request;

class VotingController extends Controller
{
    public function __construct(private VotingService $voting) {}

    public function vote(Request $request, Publication $publication)
    {
        $published = $this->voting->vote($publication, $request->user());

        return back()->with('success', $published
            ? 'Com o seu voto, o aviso entrou no quadro.'
            : 'Voto registrado.');
    }

    public function report(Request $request, Publication $publication, ReportService $reports)
    {
        $removed = $reports->report($publication, $request->user());

        return back()->with('success', $removed
            ? 'Com a sua denúncia, o aviso saiu do quadro.'
            : 'Denúncia registrada.');
    }

    public function approve(Publication $publication)
    {
        $this->voting->approve($publication);

        return back()->with('success', 'Aviso aprovado e publicado.');
    }

    public function reject(Publication $publication)
    {
        $this->voting->reject($publication);

        return back()->with('success', 'Aviso rejeitado.');
    }
}
