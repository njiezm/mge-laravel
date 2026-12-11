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
