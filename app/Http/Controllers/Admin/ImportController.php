<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportRequest;
use App\Import\AnalyseurImport;
use App\Import\ModeleClasseur;
use App\Jobs\ImportDossiersJob;
use App\Models\Import;
use App\Temps\ServiceTemps;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import Excel/CSV des dossiers : téléversement → aperçu validé ligne par ligne
 * → confirmation (création éventuelle des collaborateurs manquants) → job de queue.
 */
class ImportController extends Controller
{
    public function index(): View
    {
        return view('admin.imports.index', [
            'imports' => Import::query()->with('user:id,nom,prenom')->latest()->limit(20)->get(),
        ]);
    }

    public function store(ImportRequest $request, AnalyseurImport $analyseur): RedirectResponse
    {
        $fichier = $request->file('fichier');
        $extension = strtolower($fichier->getClientOriginalExtension() ?: 'xlsx');
        $chemin = $fichier->storeAs('imports', Str::uuid().'.'.$extension, 'local');

        try {
            $analyse = $analyseur->analyser(Storage::disk('local')->path($chemin));
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($chemin);

            return back()->withErrors(['fichier' => 'Lecture impossible : '.$e->getMessage()]);
        }

        $import = Import::query()->create([
            'user_id' => $request->user()->id,
            'type' => 'dossiers',
            'fichier' => $chemin,
            'nom_original' => mb_substr($fichier->getClientOriginalName(), 0, 250),
            'statut' => 'apercu',
            'total_lignes' => $analyse['total'],
            'lignes_valides' => $analyse['valides'],
            'lignes_erreurs' => $analyse['erreurs'],
            'rapport' => $analyse,
        ]);

        return redirect()->route('admin.imports.show', $import);
    }

    public function show(Import $import): View
    {
        return view('admin.imports.show', ['import' => $import, 'r' => $import->rapport ?? []]);
    }

    /** Avancement de l'import, interrogé par l'écran toutes les deux secondes. */
    public function progression(Import $import): JsonResponse
    {
        return response()->json($import->etat());
    }

    /**
     * Import bloqué (laissé en file d'attente sans worker, ou coupé en route) :
     * exécuté tout de suite, dans la requête. Les lots déjà traités sont mis à jour, pas dupliqués.
     */
    public function relancer(Import $import): RedirectResponse
    {
        if (! $import->sembleBloque()) {
            return back()->withErrors(['import' => 'Cet import n\'est pas bloqué.']);
        }
        $import->update(['statut' => 'en_attente']);
        // Exécuté ici même, sans passer par la file d'attente (o2switch n'a pas de worker).
        $job = new ImportDossiersJob($import->id);
        try {
            app()->call([$job, 'handle']);
        } catch (\Throwable $e) {
            report($e);
            $job->failed($e);

            return redirect()->route('admin.imports.show', $import)->withErrors(['import' => 'L\'import a échoué : '.$e->getMessage()]);
        }
        $exec = $import->refresh()->rapport['execution'] ?? null;

        return redirect()->route('admin.imports.show', $import)->with('succes', $exec
            ? sprintf('Import terminé : %d dossier(s) créé(s), %d mis à jour, %d ligne(s) ignorée(s).', $exec['crees'], $exec['mis_a_jour'], $exec['ignores'])
            : 'Import relancé.');
    }

    public function confirmer(Request $request, Import $import): RedirectResponse
    {
        if ($import->statut !== 'apercu') {
            return back()->withErrors(['import' => 'Cet import a déjà été lancé.']);
        }
        $manquants = $import->rapport['manquants'] ?? [];
        $creer = $request->boolean('creer_manquants');
        if ($manquants && ! $creer && ! $request->boolean('ignorer_manquants')) {
            return back()->withErrors(['creer_manquants' => 'Confirmez la création des collaborateurs manquants, ou choisissez de les ignorer.']);
        }
        if (($import->lignes_valides ?? 0) === 0) {
            return back()->withErrors(['import' => 'Aucune ligne valide à importer.']);
        }

        $import->update(['statut' => 'en_attente', 'options' => ['creer_manquants' => $creer]]);
        try {
            ImportDossiersJob::dispatch($import->id);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('admin.imports.show', $import)->withErrors(['import' => 'L\'import a échoué : '.$e->getMessage()]);
        }

        $import->refresh();
        $exec = $import->rapport['execution'] ?? null;
        $message = $import->statut === 'termine' && $exec
            ? sprintf('Import terminé : %d dossier(s) créé(s), %d mis à jour, %d ligne(s) ignorée(s).', $exec['crees'], $exec['mis_a_jour'], $exec['ignores'])
            : 'Import lancé : il s\'exécute en arrière-plan, rechargez cette page pour suivre la progression.';

        return redirect()->route('admin.imports.show', $import)->with('succes', $message);
    }

    /** Modèle d'import vide (en-têtes seulement). */
    public function modele(): StreamedResponse
    {
        return ModeleClasseur::telecharger();
    }

    /** Import CSV des temps réels. */
    public function temps(Request $request, ServiceTemps $temps): RedirectResponse
    {
        $request->validate(['fichier_temps' => ['required', 'file', 'max:5120', 'mimes:csv,txt']], [], ['fichier_temps' => 'fichier des temps']);
        [$n, $erreurs] = $temps->importerCsv($request->file('fichier_temps')->getRealPath(), $request->user());

        return back()->with('succes', "{$n} ligne(s) de temps importée(s).")->with('erreurs_temps', array_slice($erreurs, 0, 50));
    }
}
