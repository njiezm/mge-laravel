<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReglagesIaRequest;
use App\Ia\AssistantCampagne;
use App\Ia\ClientClaude;
use App\Ia\ErreurIa;
use App\Ia\ReglagesIa;
use App\Services\Journal;
use Illuminate\Http\RedirectResponse;

/**
 * Administration › Réglages, bloc « Intelligence artificielle (Claude) ».
 * La clé API n'est jamais renvoyée à l'écran ni écrite au journal.
 */
class ReglageIaController extends Controller
{
    public function update(ReglagesIaRequest $request, ReglagesIa $ia, Journal $journal): RedirectResponse
    {
        $v = $request->validated();
        $avant = ['active' => $ia->active(), 'modele' => $ia->modele(), 'noms_dossiers' => $ia->envoyerNomsDossiers()];
        $apres = ['active' => $request->boolean('active'), 'modele' => $v['modele'], 'noms_dossiers' => $request->boolean('noms_dossiers')];

        if (! empty($v['cle_api'])) {
            $remplace = $ia->aUneCle();
            $ia->enregistrerCle($v['cle_api']);
            $journal->ecrire('ia_cle', null, null, $remplace ? 'Clé API Anthropic remplacée' : 'Clé API Anthropic enregistrée');
        }
        $ia->enregistrer($apres);

        if ($avant['active'] !== $apres['active']) {
            $journal->ecrire('ia_activation', null, null, $apres['active'] ? 'IA activée' : 'IA désactivée', ['modele' => $apres['modele']]);
        }
        if ($avant['modele'] !== $apres['modele'] || $avant['noms_dossiers'] !== $apres['noms_dossiers']) {
            $journal->ecrire('ia_reglages', null, null, 'Réglages de l\'IA modifiés', [
                'modele' => $apres['modele'],
                'noms_dossiers' => $apres['noms_dossiers'],
            ]);
        }
        // Une synthèse produite avec d'autres réglages (modèle, noms envoyés ou non) n'est plus à jour.
        AssistantCampagne::oublierSynthese();

        return redirect()->to(route('admin.reglages.edit').'#ia')->with('succes', 'Réglages de l\'IA enregistrés.');
    }

    public function tester(ClientClaude $client): RedirectResponse
    {
        $retour = redirect()->to(route('admin.reglages.edit').'#ia');
        try {
            $modele = $client->tester();
        } catch (ErreurIa $e) {
            return $retour->with('erreur', 'Test de connexion en échec : '.$e->getMessage());
        }

        return $retour->with('succes', "Connexion réussie : la clé est acceptée et le modèle {$modele} est accessible.");
    }

    public function supprimerCle(ReglagesIa $ia, Journal $journal): RedirectResponse
    {
        $etaitActive = $ia->active();
        $ia->supprimerCle();
        $ia->enregistrer(['active' => false]);
        AssistantCampagne::oublierSynthese();
        $journal->ecrire('ia_cle', null, null, 'Clé API Anthropic supprimée'.($etaitActive ? ' (IA désactivée)' : ''));

        return redirect()->to(route('admin.reglages.edit').'#ia')->with('succes', 'Clé API supprimée. L\'IA est désactivée.');
    }
}
