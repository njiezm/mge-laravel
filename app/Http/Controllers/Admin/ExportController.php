<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ServiceExport;
use App\Http\Controllers\Controller;
use App\Models\ExportPlanifie;
use App\Services\Journal;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExportController extends Controller
{
    public function index(): View
    {
        return view('admin.exports', [
            'jeux' => ServiceExport::JEUX,
            'formats' => ServiceExport::FORMATS,
            'planifies' => ExportPlanifie::query()->with('auteur:id,nom,prenom')->orderBy('nom')->get(),
        ]);
    }

    public function telecharger(Request $request, ServiceExport $service, Journal $journal): Response
    {
        $v = $request->validate([
            'jeu' => ['required', Rule::in(array_keys(ServiceExport::JEUX))],
            'format' => ['required', Rule::in(array_keys(ServiceExport::FORMATS))],
        ]);
        $fichier = $service->generer($v['jeu'], $v['format']);
        $journal->ecrire('export', null, null, ServiceExport::JEUX[$v['jeu']].' ('.strtoupper($v['format']).')');

        return response($fichier['contenu'], 200, [
            'Content-Type' => $fichier['mime'],
            'Content-Disposition' => 'attachment; filename="'.$fichier['nom'].'"',
        ]);
    }
}
