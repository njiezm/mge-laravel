<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportPlanifieRequest;
use App\Models\ExportPlanifie;
use App\Services\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

class ExportPlanifieController extends Controller
{
    public function store(ExportPlanifieRequest $request, Journal $journal): RedirectResponse
    {
        $export = new ExportPlanifie($request->validated() + ['actif' => true, 'cree_par' => $request->user()->id]);
        $export->prochain_envoi_at = $export->calculerProchainEnvoi();
        $export->save();
        $journal->ecrire('export_planifie', 'export_planifie', $export->id, 'Créé : '.$export->nom);

        return back()->with('succes', 'Export planifié créé. Prochain envoi : '.$export->prochain_envoi_at->format('d/m/Y H:i').'.');
    }

    public function basculer(ExportPlanifie $exportPlanifie): RedirectResponse
    {
        $exportPlanifie->update([
            'actif' => ! $exportPlanifie->actif,
            'prochain_envoi_at' => $exportPlanifie->actif ? null : $exportPlanifie->calculerProchainEnvoi(),
        ]);

        return back()->with('succes', $exportPlanifie->actif ? 'Export réactivé.' : 'Export mis en pause.');
    }

    public function envoyer(ExportPlanifie $exportPlanifie): RedirectResponse
    {
        Artisan::call('exports:planifies', ['--id' => $exportPlanifie->id]);

        return back()->with('succes', 'Export envoyé à '.implode(', ', $exportPlanifie->listeDestinataires()).'.');
    }

    public function destroy(ExportPlanifie $exportPlanifie, Journal $journal): RedirectResponse
    {
        $journal->ecrire('export_planifie', 'export_planifie', $exportPlanifie->id, 'Supprimé : '.$exportPlanifie->nom);
        $exportPlanifie->delete();

        return back()->with('succes', 'Export planifié supprimé.');
    }
}
