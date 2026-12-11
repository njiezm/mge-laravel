<?php

namespace App\Jobs;

use App\Import\ExecuteurImport;
use App\Models\Import;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Exécution de l'import des dossiers en file d'attente.
 */
class ImportDossiersJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(public readonly int $importId) {}

    public function handle(ExecuteurImport $executeur): void
    {
        $import = Import::query()->find($this->importId);
        if (! $import || ! in_array($import->statut, ['en_attente', 'apercu'], true)) {
            return;
        }
        $executeur->executer($import);
    }

    public function failed(Throwable $e): void
    {
        $import = Import::query()->find($this->importId);
        $import?->update([
            'statut' => 'echoue',
            'rapport' => array_merge($import->rapport ?? [], ['echec' => mb_substr($e->getMessage(), 0, 500)]),
        ]);
    }
}
