<?php

namespace App\Console\Commands;

use App\Jobs\ImportDossiersJob;
use App\Models\Import;
use Illuminate\Console\Command;
use Throwable;

/**
 * Secours en SSH : exécute les imports restés « en attente » (mis en file d'attente
 * par une version précédente, sans worker pour les traiter) ou bloqués « en cours ».
 */
class LancerImports extends Command
{
    protected $signature = 'mgp:lancer-imports {import? : numéro d\'un import précis}';

    protected $description = 'Exécute tout de suite les imports en attente ou bloqués';

    public function handle(): int
    {
        $imports = Import::query()
            ->when($this->argument('import'), fn ($q, $id) => $q->whereKey($id))
            ->whereIn('statut', ['en_attente', 'en_cours'])
            ->orderBy('id')
            ->get()
            ->filter(fn (Import $i) => $i->statut === 'en_attente' || $i->sembleBloque() || $this->argument('import'));

        if ($imports->isEmpty()) {
            $this->info('Aucun import en attente.');

            return self::SUCCESS;
        }

        $code = self::SUCCESS;
        foreach ($imports as $import) {
            $this->line("Import n° {$import->id} ({$import->nom_original})…");
            $import->update(['statut' => 'en_attente']);
            $job = new ImportDossiersJob($import->id);
            try {
                app()->call([$job, 'handle']);
                $exec = $import->refresh()->rapport['execution'] ?? [];
                $this->info(sprintf('  terminé : %d créé(s), %d mis à jour, %d ignoré(s).', $exec['crees'] ?? 0, $exec['mis_a_jour'] ?? 0, $exec['ignores'] ?? 0));
            } catch (Throwable $e) {
                report($e);
                $job->failed($e);
                $this->error('  échec : '.$e->getMessage());
                $code = self::FAILURE;
            }
        }

        return $code;
    }
}
