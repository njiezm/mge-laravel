<?php

namespace App\Console\Commands;

use App\Exports\ServiceExport;
use App\Mail\ExportPlanifieMail;
use App\Models\ExportPlanifie;
use App\Services\Journal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class EnvoyerExportsPlanifies extends Command
{
    protected $signature = 'exports:planifies {--id= : Envoie immédiatement cet export}';

    protected $description = 'Envoie par e-mail les exports planifiés arrivés à échéance';

    public function handle(ServiceExport $service, Journal $journal): int
    {
        $requete = ExportPlanifie::query()->where('actif', true);
        if ($id = $this->option('id')) {
            $requete->whereKey($id);
        } else {
            $requete->where(fn ($q) => $q->whereNull('prochain_envoi_at')->orWhere('prochain_envoi_at', '<=', now()));
        }

        $n = 0;
        foreach ($requete->get() as $export) {
            try {
                $fichier = $service->generer($export->jeu, $export->format);
                foreach ($export->listeDestinataires() as $email) {
                    Mail::to($email)->send(new ExportPlanifieMail($export, $fichier['contenu'], $fichier['nom'], $fichier['mime']));
                }
                $export->update(['dernier_envoi_at' => now(), 'prochain_envoi_at' => $export->calculerProchainEnvoi()]);
                $journal->ecrire('export_planifie', 'export_planifie', $export->id, 'Envoyé : '.$export->nom);
                $n++;
            } catch (\Throwable $e) {
                report($e);
                $this->error("Échec de l'export {$export->id} : {$e->getMessage()}");
            }
        }
        $this->info("{$n} export(s) envoyé(s).");

        return self::SUCCESS;
    }
}
