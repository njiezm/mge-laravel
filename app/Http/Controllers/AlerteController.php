<?php

namespace App\Http\Controllers;

use App\Enums\NiveauAlerte;
use App\Models\Alerte;
use App\Services\ServiceDossier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlerteController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'etat' => ['nullable', Rule::in(['ouvertes', 'levees', 'toutes'])],
            'niveau' => ['nullable', Rule::enum(NiveauAlerte::class)],
        ]);
        $etat = $f['etat'] ?? 'ouvertes';

        $alertes = Alerte::query()->visiblesPar($request->user())
            ->with(['dossier:id,code,client', 'user:id,nom,prenom', 'leveePar:id,nom,prenom'])
            ->when($etat === 'ouvertes', fn ($q) => $q->where('ouverte', true))
            ->when($etat === 'levees', fn ($q) => $q->where('ouverte', false))
            ->when($f['niveau'] ?? null, fn ($q, $n) => $q->where('niveau', $n))
            ->orderByDesc('ouverte')
            ->orderByRaw("CASE niveau WHEN 'critique' THEN 0 WHEN 'attention' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(25)->withQueryString();

        return view('alertes.index', compact('alertes', 'etat', 'f'));
    }

    public function lever(Request $request, Alerte $alerte, ServiceDossier $service): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $autorise = $user->estEncadrement()
            || $alerte->user_id === $user->id
            || ($alerte->dossier && $user->can('update', $alerte->dossier));
        abort_unless($autorise, 403);
        $service->leverAlerte($alerte, $user);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => 'Alerte levée.'])
            : back()->with('succes', 'Alerte levée.');
    }
}
