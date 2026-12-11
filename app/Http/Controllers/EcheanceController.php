<?php

namespace App\Http\Controllers;

use App\Enums\StatutDossier;
use App\Models\Dossier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Échéances (encadrement) : dossiers non terminés triés par échéance,
 * avec le ratio heures réalisées / heures prévues.
 */
class EcheanceController extends Controller
{
    public function __invoke(Request $request): View
    {
        $f = $request->validate([
            'periode' => ['nullable', Rule::in(['depassees', '7', '30', 'toutes'])],
            'statut' => ['nullable', Rule::enum(StatutDossier::class)],
            'portefeuille' => ['nullable', 'string', 'max:120'],
        ]);
        $periode = $f['periode'] ?? '30';
        $aujourdhui = today();

        $base = Dossier::query()->actifs()->whereNotNull('echeance');
        $compteurs = [
            'depassees' => (clone $base)->where('echeance', '<', $aujourdhui)->count(),
            '7' => (clone $base)->whereBetween('echeance', [$aujourdhui, $aujourdhui->copy()->addDays(7)])->count(),
            '30' => (clone $base)->whereBetween('echeance', [$aujourdhui, $aujourdhui->copy()->addDays(30)])->count(),
        ];

        $dossiers = $base->with('affectations.user:id,nom,prenom')
            ->when($periode === 'depassees', fn ($q) => $q->where('echeance', '<', $aujourdhui))
            ->when(in_array($periode, ['7', '30'], true), fn ($q) => $q->whereBetween('echeance', [$aujourdhui, $aujourdhui->copy()->addDays((int) $periode)]))
            ->when($f['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->when($f['portefeuille'] ?? null, fn ($q, $p) => $q->where('portefeuille', $p))
            ->orderBy('echeance')->orderBy('code')
            ->paginate(30)->withQueryString();

        return view('echeances', [
            'dossiers' => $dossiers,
            'periode' => $periode,
            'f' => $f,
            'compteurs' => $compteurs,
            'portefeuilles' => Dossier::query()->whereNotNull('portefeuille')->distinct()->orderBy('portefeuille')->pluck('portefeuille'),
        ]);
    }
}
