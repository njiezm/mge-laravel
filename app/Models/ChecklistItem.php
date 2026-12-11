<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItem extends Model
{
    protected $fillable = ['dossier_id', 'categorie', 'libelle', 'obligatoire', 'fait', 'fait_par', 'fait_le', 'position'];

    protected function casts(): array
    {
        return ['obligatoire' => 'boolean', 'fait' => 'boolean', 'fait_le' => 'datetime'];
    }

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(Dossier::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fait_par');
    }
}
