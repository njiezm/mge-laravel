<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ExportPlanifie extends Model
{
    protected $table = 'exports_planifies';

    protected $fillable = ['nom', 'jeu', 'format', 'frequence', 'jour', 'heure', 'destinataires', 'actif', 'dernier_envoi_at', 'prochain_envoi_at', 'cree_par'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'dernier_envoi_at' => 'datetime', 'prochain_envoi_at' => 'datetime', 'jour' => 'integer'];
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /** @return list<string> */
    public function listeDestinataires(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[;,\s]+/', (string) $this->destinataires))));
    }

    /** Calcule la prochaine exécution strictement après $apres. */
    public function calculerProchainEnvoi(?Carbon $apres = null): Carbon
    {
        $apres ??= now();
        [$h, $m] = array_map('intval', explode(':', $this->heure ?: '08:00') + [0, 0]);
        $candidat = $apres->copy()->setTime($h, $m);

        switch ($this->frequence) {
            case 'hebdomadaire':
                $jour = max(1, min(7, (int) ($this->jour ?: 1)));
                while ($candidat->dayOfWeekIso !== $jour || $candidat->lte($apres)) {
                    $candidat->addDay()->setTime($h, $m);
                }
                break;
            case 'mensuel':
                $jour = max(1, min(28, (int) ($this->jour ?: 1)));
                $candidat->day($jour);
                if ($candidat->lte($apres)) {
                    $candidat->addMonthNoOverflow()->day($jour);
                }
                break;
            default: // quotidien
                if ($candidat->lte($apres)) {
                    $candidat->addDay();
                }
        }

        return $candidat;
    }
}
