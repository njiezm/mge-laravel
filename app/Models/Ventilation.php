<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Heures prévues d'un intervenant sur un dossier pour un mois donné.
 */
class Ventilation extends Model
{
    protected $fillable = ['dossier_id', 'user_id', 'mois', 'heures'];

    protected function casts(): array
    {
        return ['mois' => 'date', 'heures' => 'float'];
    }

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(Dossier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
