<?php

namespace App\Models;

use App\Enums\RoleDossier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Affectation extends Model
{
    protected $fillable = ['dossier_id', 'user_id', 'role_dossier', 'heures_prevues', 'commentaire'];

    protected function casts(): array
    {
        return [
            'role_dossier' => RoleDossier::class,
            'heures_prevues' => 'float',
        ];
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
