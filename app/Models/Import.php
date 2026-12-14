<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Import extends Model
{
    protected $fillable = ['user_id', 'type', 'fichier', 'nom_original', 'statut', 'total_lignes', 'lignes_valides', 'lignes_erreurs', 'options', 'rapport', 'termine_at'];

    protected function casts(): array
    {
        return ['options' => 'array', 'rapport' => 'array', 'termine_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estEnCours(): bool
    {
        return in_array($this->statut, ['en_attente', 'en_cours'], true);
    }

    /**
     * Import qui n'avance plus : en attente depuis plus d'une minute (aucun worker
     * ne prend la file), ou en cours sans nouveau lot depuis dix minutes.
     */
    public function sembleBloque(): bool
    {
        $depuis = $this->updated_at;

        return match ($this->statut) {
            'en_attente' => $depuis !== null && $depuis->lt(now()->subMinute()),
            'en_cours' => $depuis !== null && $depuis->lt(now()->subMinutes(10)),
            default => false,
        };
    }

    /** État de l'import pour l'écran qui suit l'avancement. */
    public function etat(): array
    {
        $p = $this->rapport['progression'] ?? null;

        return [
            'statut' => $this->statut,
            'libelle' => $this->libelleStatut(),
            'en_cours' => $this->estEnCours(),
            'bloque' => $this->sembleBloque(),
            'lot' => $p['lot'] ?? 0,
            'lots' => $p['lots'] ?? null,
            'lignes' => $p['lignes'] ?? 0,
            'total' => (int) $this->lignes_valides,
            'pourcentage' => $p && ($p['lots'] ?? 0) > 0 ? (int) round($p['lot'] / $p['lots'] * 100) : 0,
        ];
    }

    public function libelleStatut(): string
    {
        return match ($this->statut) {
            'apercu' => 'Aperçu',
            'en_attente' => 'En attente',
            'en_cours' => 'En cours',
            'termine' => 'Terminé',
            'echoue' => 'Échoué',
            default => $this->statut,
        };
    }
}
