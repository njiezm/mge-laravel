<?php

namespace App\Http\Controllers;

use App\Ia\AssistantCampagne;
use App\Ia\ErreurIa;
use App\Ia\ReglagesIa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Tableau de bord, bloc « Assistant IA » (associé, chef de mission, admin) :
 * synthèse de la campagne à la demande et question libre.
 */
class AssistantIaController extends Controller
{
    public function synthese(ReglagesIa $ia, AssistantCampagne $assistant): RedirectResponse
    {
        $retour = redirect()->to(route('tableau-de-bord').'#assistant-ia');
        if (! $ia->utilisable()) {
            return $retour->with('erreur', ErreurIa::nonConfiguree()->getMessage());
        }
        try {
            $assistant->genererSynthese();
        } catch (ErreurIa $e) {
            return $retour->with('erreur', 'Synthèse impossible : '.$e->getMessage());
        }

        return $retour->with('succes', 'Synthèse de la campagne générée.');
    }

    public function question(Request $request, ReglagesIa $ia, AssistantCampagne $assistant): RedirectResponse
    {
        $max = (int) config('ia.question_max_caracteres', 500);
        $question = trim((string) $request->validate(
            ['question' => ['required', 'string', 'min:3', "max:{$max}"]],
            [],
            ['question' => 'question'],
        )['question']);

        $retour = redirect()->to(route('tableau-de-bord').'#assistant-ia')->with('ia_question', $question);
        if (! $ia->utilisable()) {
            return $retour->with('erreur', ErreurIa::nonConfiguree()->getMessage());
        }
        try {
            $reponse = $assistant->repondre($question);
        } catch (ErreurIa $e) {
            return $retour->with('erreur', 'Pas de réponse : '.$e->getMessage());
        }

        return $retour->with('ia_reponse', $reponse);
    }
}
