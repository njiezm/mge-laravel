<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VentilationHistorique extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['dossier_id', 'user_id', 'mois', 'ancienne_valeur', 'nouvelle_valeur', 'delta', 'justification', 'modifie_par'];

    protected function casts(): array
    {
        return ['mois' => 'date', 'ancienne_valeur' => 'float', 'nouvelle_valeur' => 'float', 'delta' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
}
