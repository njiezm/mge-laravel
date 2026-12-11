<?php

namespace App\Http\Controllers;

use App\Enums\StatutDossier;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KanbanController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $filtres = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'portefeuille' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $dossiers = Dossier::query()->visiblesPar($user)
            ->with('affectations.user:id,nom,prenom')
            ->when($filtres['user_id'] ?? null, fn ($q, $id) => $q->affecteA((int) $id))
            ->when($filtres['portefeuille'] ?? null, fn ($q, $p) => $q->where('portefeuille', $p))
            ->when($filtres['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('code', 'ilike', "%{$t}%")->orWhere('client', 'ilike', "%{$t}%")))
            ->orderBy('echeance')->orderBy('code')
            ->get();

        $colonnes = [];
        foreach (StatutDossier::ordonnes() as $s) {
            $colonnes[] = ['statut' => $s, 'dossiers' => $dossiers->where('statut', $s)->values()];
        }

        $transitions = [];
        foreach (StatutDossier::cases() as $s) {
            $transitions[$s->value] = array_map(fn ($t) => $t->value, $s->transitionsAutorisees());
        }

        return view('kanban', [
            'colonnes' => $colonnes,
            'transitions' => $transitions,
            'filtres' => $filtres,
            'utilisateurs' => $user->estEncadrement() ? User::query()->actifs()->production()->orderBy('nom')->get(['id', 'nom', 'prenom']) : collect(),
            'portefeuilles' => Dossier::query()->whereNotNull('portefeuille')->distinct()->orderBy('portefeuille')->pluck('portefeuille'),
        ]);
    }
}
