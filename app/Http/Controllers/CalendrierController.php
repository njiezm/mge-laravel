<?php

namespace App\Http\Controllers;

use App\Enums\StatutDossier;
use App\Models\Dossier;
use App\Models\User;
use App\Planification\JoursFeriesMartinique;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendrierController extends Controller
{
    public function index(Request $request): View
    {
        return view('planning.calendrier', [
            'utilisateurs' => $request->user()->estEncadrement()
                ? User::query()->actifs()->production()->orderBy('nom')->get(['id', 'nom', 'prenom'])
                : collect(),
        ]);
    }

    public function evenements(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date'],
            'user' => ['nullable', 'string', 'max:10'],
            'statuts' => ['nullable', 'string', 'max:200'],
        ]);
        $user = $request->user();
        $debut = Carbon::parse($data['start'])->startOfDay();
        $fin = Carbon::parse($data['end'])->startOfDay();

        // « moi » par défaut ; l'encadrement peut voir « tous » ou un collaborateur.
        $cible = $data['user'] ?? 'moi';
        $requete = Dossier::query()->whereNotNull('date_debut')->whereNotNull('date_fin')
            ->where('date_debut', '<=', $fin)->where('date_fin', '>=', $debut);
        if (! $user->estEncadrement() || $cible === 'moi') {
            $requete->affecteA($user->id);
        } elseif ($cible !== 'tous' && ctype_digit($cible)) {
            $requete->affecteA((int) $cible);
        }
        if (! empty($data['statuts'])) {
            $requete->whereIn('statut', array_intersect(explode(',', $data['statuts']), array_column(StatutDossier::cases(), 'value')));
        }

        $evenements = $requete->orderBy('date_debut')->limit(800)->get()->map(fn (Dossier $d) => [
            'id' => $d->id,
            'title' => $d->code.' · '.$d->client,
            'start' => $d->date_debut->toDateString(),
            'end' => $d->date_fin->copy()->addDay()->toDateString(), // fin exclusive
            'color' => $d->statut->hex(),
            'url' => route('dossiers.show', $d),
            'extendedProps' => ['statut' => $d->statut->libelle()],
        ])->all();

        // Jours fériés de la Martinique en arrière-plan.
        for ($annee = $debut->year; $annee <= $fin->year; $annee++) {
            foreach (JoursFeriesMartinique::pour($annee) as $date => $libelle) {
                if ($date >= $debut->toDateString() && $date <= $fin->toDateString()) {
                    $evenements[] = ['start' => $date, 'display' => 'background', 'title' => $libelle, 'classNames' => ['fc-ferie']];
                }
            }
        }

        return response()->json($evenements);
    }
}
