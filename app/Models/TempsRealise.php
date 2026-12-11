<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TempsRealise extends Model
{
    protected $table = 'temps_realises';

    protected $fillable = ['dossier_id', 'user_id', 'date', 'heures', 'source', 'commentaire', 'saisi_par'];

    protected function casts(): array
    {
        return ['date' => 'date', 'heures' => 'float'];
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
