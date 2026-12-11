<?php

namespace App\Http\Controllers;

use App\Enums\EtapeWorkflow;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Models\AuditLog;
use App\Models\Dossier;
use App\Models\User;
use App\Planification\DetecteurRisques;
use App\Support\Reglages;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DossierController extends Controller
{
    private const TRIS = ['code', 'client', 'echeance', 'date_debut', 'date_fin', 'heures_prevues', 'heures_realisees', 'statut'];

    public function index(Request $request, Reglages $reglages): View
    {
        $user = $request->user();
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'statut' => ['nullable', Rule::enum(StatutDossier::class)],
            'portefeuille' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'max:60'],
            'portee' => ['nullable', Rule::in(['miens', 'tous'])],
            'user_id' => ['nullable', 'integer'],
            'retard' => ['nullable', 'boolean'],
            'tri' => ['nullable', Rule::in(self::TRIS)],
            'sens' => ['nullable', Rule::in(['asc', 'desc'])],
            'par_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
        ]);
        $portee = $user->estEncadrement() ? ($f['portee'] ?? 'tous') : 'miens';
        $tri = $f['tri'] ?? 'echeance';
        $sens = $f['sens'] ?? 'asc';

        $dossiers = Dossier::query()
            ->with('affectations.user:id,nom,prenom')
            ->when($portee === 'miens', fn ($q) => $q->affecteA($user->id))
            ->when($portee === 'tous' && ($f['user_id'] ?? null), fn ($q) => $q->affecteA((int) $f['user_id']))
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('code', 'ilike', "%{$t}%")->orWhere('client', 'ilike', "%{$t}%")->orWhere('groupe_client', 'ilike', "%{$t}%")))
            ->when($f['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->when($f['portefeuille'] ?? null, fn ($q, $p) => $q->where('portefeuille', $p))
            ->when($f['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($request->boolean('retard'), fn ($q) => $q->where('statut', '!=', StatutDossier::LiasseEnvoyee->value)
                ->where(fn ($w) => $w->where('statut', StatutDossier::EnRetard->value)->orWhere('echeance', '<', today())))
            ->orderByRaw($tri === 'echeance' ? "echeance {$sens} NULLS LAST" : "{$tri} {$sens}")
            ->orderBy('code')
            ->paginate($f['par_page'] ?? 25)
            ->withQueryString();

        return view('dossiers.index', [
            'dossiers' => $dossiers,
            'f' => $f,
            'portee' => $portee,
            'tri' => $tri,
            'sens' => $sens,
            'utilisateurs' => $user->estEncadrement() ? User::query()->actifs()->production()->orderBy('nom')->get(['id', 'nom', 'prenom']) : collect(),
            'portefeuilles' => Dossier::query()->whereNotNull('portefeuille')->distinct()->orderBy('portefeuille')->pluck('portefeuille'),
            'types' => Dossier::query()->whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    public function show(Request $request, Dossier $dossier, Reglages $reglages, DetecteurRisques $detecteur): View
    {
        $dossier->load([
            'affectations.user',
            'checklist.auteur:id,nom,prenom',
            'alertes' => fn ($q) => $q->latest()->limit(20),
            'alertes.leveePar:id,nom,prenom',
            'ventilations',
            'historiqueVentilation' => fn ($q) => $q->limit(30),
            'historiqueVentilation.user:id,nom,prenom',
            'historiqueVentilation.auteur:id,nom,prenom',
            'temps' => fn ($q) => $q->latest('date')->limit(30),
            'temps.user:id,nom,prenom',
        ]);
        $this->authorize('view', $dossier);

        $mois = $reglages->moisVentilation();
        $ventilation = [];
        foreach ($dossier->ventilations as $v) {
            $ventilation[$v->user_id][$v->mois->format('Y-m-01')] = $v->heures;
        }
        $audit = AuditLog::query()->with('user:id,nom,prenom')
            ->where('cible_type', 'dossier')->where('cible_id', $dossier->id)
            ->latest('created_at')->limit(40)->get();

        $user = $request->user();
        $candidats = $user->can('piloter', $dossier)
            ? User::query()->actifs()->production()->orderBy('nom')->get(['id', 'nom', 'prenom', 'role'])
            : collect();

        return view('dossiers.show', [
            'dossier' => $dossier,
            'mois' => $mois,
            'ventilation' => $ventilation,
            'audit' => $audit,
            'risques' => $detecteur->analyser($dossier),
            'transitions' => array_values(array_filter($dossier->statut->transitionsAutorisees(),
                fn ($s) => $user->estEncadrement() || ! StatutDossier::transitionReserveeEncadrement($dossier->statut, $s))),
            'etapes' => EtapeWorkflow::cases(),
            'roles' => RoleDossier::cases(),
            'candidats' => $candidats,
            'seuilJustification' => (float) $reglages->get('seuil_justification_ventilation'),
            'monAffectation' => $dossier->affectations->firstWhere('user_id', $user->id),
        ]);
    }
}
