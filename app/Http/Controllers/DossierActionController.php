<?php

namespace App\Http\Controllers;

use App\Enums\EtapeWorkflow;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Enums\TypeAlerte;
use App\Http\Requests\Dossier\ChangerEtapeRequest;
use App\Http\Requests\Dossier\ChangerStatutRequest;
use App\Http\Requests\Dossier\ChecklistRequest;
use App\Http\Requests\Dossier\CommentaireRequest;
use App\Http\Requests\Dossier\CreerAlerteRequest;
use App\Http\Requests\Dossier\ModifierDatesRequest;
use App\Http\Requests\Dossier\ReaffecterRequest;
use App\Http\Requests\Dossier\SaisirTempsRequest;
use App\Http\Requests\Dossier\VentilationRequest;
use App\Models\Alerte;
use App\Models\Dossier;
use App\Models\User;
use App\Planification\Contrats\SuggestionProvider;
use App\Planification\Suggestion;
use App\Services\Journal;
use App\Services\ServiceDossier;
use App\Temps\ServiceTemps;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Actions sur un dossier (fiche, Kanban). Réponse JSON si la requête l'attend.
 */
class DossierActionController extends Controller
{
    public function __construct(private readonly ServiceDossier $service) {}

    public function statut(ChangerStatutRequest $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        $cible = StatutDossier::from($request->string('statut'));
        $this->service->changerStatut($dossier, $cible, $request->user());

        return $this->repondre($request, 'Statut : '.$cible->libelle().'.', [
            'statut' => $cible->value, 'libelle' => $cible->libelle(), 'couleur' => $cible->couleur(),
        ]);
    }

    public function dates(ModifierDatesRequest $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        $this->service->modifierDates(
            $dossier,
            Carbon::parse($request->input('date_debut')),
            Carbon::parse($request->input('date_fin')),
            $request->filled('echeance') ? Carbon::parse($request->input('echeance')) : null,
            $request->user(),
        );

        return $this->repondre($request, 'Dates mises à jour, ventilation recalculée.');
    }

    public function workflow(ChangerEtapeRequest $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        $this->service->changerEtape($dossier, EtapeWorkflow::from($request->string('etape_workflow')), $request->user());

        return $this->repondre($request, 'Étape du workflow mise à jour.');
    }

    public function checklist(ChecklistRequest $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        $ok = $this->service->mettreAJourChecklist($dossier, $request->input('faits', []), $request->user());

        return $this->repondre($request, $ok ? 'Checklist enregistrée : pièces critiques complètes.' : 'Checklist enregistrée.', ['pieces_critiques_ok' => $ok]);
    }

    public function commentaire(CommentaireRequest $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        $affectation = $dossier->affectations()->findOrFail($request->integer('affectation_id'));
        // Chacun commente sa ligne ; l'encadrement peut commenter toutes les lignes.
        abort_unless($request->user()->estEncadrement() || $affectation->user_id === $request->user()->id, 403);
        $this->service->commenter($affectation, $request->input('commentaire'));

        return $this->repondre($request, 'Commentaire enregistré.');
    }

    public function temps(SaisirTempsRequest $request, Dossier $dossier, ServiceTemps $temps, Journal $journal): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $pour = $user->estEncadrement() && $request->filled('user_id') ? User::query()->findOrFail($request->integer('user_id')) : $user;
        $t = $temps->saisir($dossier, $pour, Carbon::parse($request->input('date')), (float) $request->input('heures'), $request->input('commentaire'), $user);
        $journal->ecrire('temps_saisi', 'dossier', $dossier->id, sprintf('%s h le %s (%s)', str_replace('.', ',', (string) $t->heures), $t->date->format('d/m/Y'), $pour->nom_complet));

        return $this->repondre($request, 'Temps enregistré.');
    }

    public function reaffecter(ReaffecterRequest $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        $this->service->reaffecter($dossier, RoleDossier::from($request->string('role_dossier')), User::query()->findOrFail($request->integer('user_id')), $request->user());

        return $this->repondre($request, 'Dossier réaffecté.');
    }

    public function ventilation(VentilationRequest $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        $n = $this->service->enregistrerVentilation($dossier, $request->input('ventilation', []), $request->input('justification'), $request->user());

        return $this->repondre($request, $n ? "{$n} valeur(s) de ventilation enregistrée(s)." : 'Aucune modification.');
    }

    public function suggestions(Request $request, Dossier $dossier, SuggestionProvider $provider): JsonResponse
    {
        $this->authorize('piloter', $dossier);
        $role = RoleDossier::from($request->validate(['role' => ['required', Rule::enum(RoleDossier::class)]])['role']);
        // Le fournisseur (règles ou IA) n'est connu qu'après le calcul : repli possible sur les règles.
        $suggestions = $provider->suggererReaffectation($dossier, $role);

        return response()->json([
            'fournisseur' => $provider->nom(),
            'suggestions' => $suggestions->map(fn (Suggestion $s) => [
                'user_id' => $s->user->id,
                'nom' => $s->user->nom_complet,
                'role' => $s->user->role->libelle(),
                'charge' => $s->chargeHeures,
                'capacite' => $s->capaciteHeures,
                'taux' => (int) round($s->tauxCharge() * 100),
                'raison' => $s->raison,
                'explication' => $s->explication,
            ])->values(),
        ]);
    }

    public function alerte(CreerAlerteRequest $request, Dossier $dossier, Journal $journal): JsonResponse|RedirectResponse
    {
        Alerte::query()->create([
            'dossier_id' => $dossier->id,
            'type' => TypeAlerte::Manuelle,
            'niveau' => $request->string('niveau')->toString(),
            'titre' => $request->string('titre')->toString(),
            'message' => $request->input('message'),
            'creee_par' => $request->user()->id,
            'ouverte' => true,
        ]);
        $journal->ecrire('alerte_creee', 'dossier', $dossier->id, $request->string('titre')->toString());

        return $this->repondre($request, 'Alerte créée.');
    }

    private function repondre(Request $request, string $message, array $donnees = []): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message] + $donnees)
            : back()->with('succes', $message);
    }
}
