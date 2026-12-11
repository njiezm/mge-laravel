<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Support\Aide;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Aide intégrée : guides par rôle, gestes clés, FAQ, guide PDF et visite guidée.
 */
class AideController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('aide.index', [
            'guides' => Aide::guides(),
            'gestes' => $this->gestesPour($user->role),
            'faq' => Aide::faq(),
            'roleActif' => $user->role->value,
        ]);
    }

    /** Guide PDF, généré à partir du même contenu que la page. */
    public function pdf(Request $request): Response
    {
        $pdf = Pdf::loadView('aide.pdf', [
            'guides' => Aide::guides(),
            'gestes' => $this->gestesPour($request->user()->role),
            'faq' => Aide::faq(),
            'version' => config('mgp.version'),
        ])->setPaper('a4');

        return $pdf->download('mg-planner-guide-utilisateur.pdf');
    }

    /** Visite terminée ou passée : on ne la relance plus automatiquement. */
    public function visiteVue(Request $request): JsonResponse
    {
        $request->user()->forceFill(['visite_vue_at' => now()])->save();

        return response()->json(['ok' => true]);
    }

    /** Gestes visibles pour un rôle (l'admin voit tout). */
    private function gestesPour(Role $role): array
    {
        return array_values(array_filter(Aide::gestes(), fn (array $g) => $role === Role::Admin || in_array($role->value, $g['roles'], true)));
    }
}
