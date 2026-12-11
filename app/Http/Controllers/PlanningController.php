<?php

namespace App\Http\Controllers;

use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Models\Dossier;
use App\Models\User;
use App\Support\Reglages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Planning en diagramme de Gantt (frappe-gantt).
 * Le planning global est consultable par tous ; la fiche d'un dossier reste
 * réservée aux intervenants et à l'encadrement.
 */
class PlanningController extends Controller
{
    public function global(Reglages $reglages): View
    {
        return view('planning.gantt', [
            'titre' => 'Planning global',
            'mien' => false,
            'utilisateurs' => User::query()->actifs()->production()->orderBy('nom')->get(['id', 'nom', 'prenom']),
            'portefeuilles' => $this->portefeuilles($reglages),
        ]);
    }

    public function mien(Reglages $reglages): View
    {
        return view('planning.gantt', [
            'titre' => 'Mon planning',
            'mien' => true,
            'utilisateurs' => collect(),
            'portefeuilles' => $this->portefeuilles($reglages),
        ]);
    }

    public function donnees(Request $request): JsonResponse
    {
        $filtres = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'statut' => ['nullable', Rule::enum(StatutDossier::class)],
            'portefeuille' => ['nullable', 'string', 'max:120'],
            'mien' => ['nullable', 'boolean'],
        ]);
        $user = $request->user();
        $userId = $request->boolean('mien') ? $user->id : ($filtres['user_id'] ?? null);

        $dossiers = Dossier::query()
            ->with(['affectations.user:id,nom,prenom'])
            ->whereNotNull('date_debut')->whereNotNull('date_fin')
            ->when($userId, fn ($q) => $q->affecteA((int) $userId))
            ->when($filtres['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->when($filtres['portefeuille'] ?? null, fn ($q, $p) => $q->where('portefeuille', $p))
            ->orderBy('date_debut')->limit(600)->get();

        $taches = $dossiers->map(function (Dossier $d) use ($user) {
            $collab = $d->intervenant(RoleDossier::Collaborateur);
            $accessible = $user->estEncadrement() || $d->affectations->contains('user_id', $user->id);
            $retard = $d->estEnRetard();

            return [
                'id' => 'd'.$d->id,
                'name' => $d->code.' · '.$d->client.($collab ? ' ('.$collab->initiales.')' : ''),
                'start' => $d->date_debut->toDateString(),
                'end' => $d->date_fin->toDateString(),
                'progress' => (int) round($d->statut->avancement() * 100),
                // frappe-gantt n'accepte qu'une seule classe CSS.
                'custom_class' => $retard ? 'gantt-retard' : 'gantt-statut-'.$d->statut->couleur(),
                'statut' => $d->statut->libelle(),
                'collaborateur' => $collab?->nom_complet,
                'echeance' => $d->echeance?->format('d/m/Y'),
                'heures' => $d->heures_prevues,
                'url' => $accessible ? route('dossiers.show', $d) : null,
                'tri' => ($collab?->nom ?? 'zzz').'|'.$d->date_debut->toDateString(),
            ];
        })->sortBy('tri')->values();

        return response()->json(['taches' => $taches]);
    }

    /** @return list<string> */
    private function portefeuilles(Reglages $reglages): array
    {
        $enBase = Dossier::query()->whereNotNull('portefeuille')->distinct()->orderBy('portefeuille')->pluck('portefeuille')->all();

        return array_values(array_unique([...$reglages->portefeuilles(), ...$enBase]));
    }
}
