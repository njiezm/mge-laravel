<?php

namespace App\Models;

use App\Enums\NiveauAlerte;
use App\Enums\TypeAlerte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alerte extends Model
{
    protected $fillable = ['dossier_id', 'user_id', 'type', 'niveau', 'titre', 'message', 'cle', 'ouverte', 'creee_par', 'levee_par', 'levee_le'];

    protected function casts(): array
    {
        return [
            'type' => TypeAlerte::class,
            'niveau' => NiveauAlerte::class,
            'ouverte' => 'boolean',
            'levee_le' => 'datetime',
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

    public function leveePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'levee_par');
    }

    public function scopeOuvertes(Builder $q): Builder
    {
        return $q->where('ouverte', true);
    }

    /** Alertes visibles par un utilisateur : les siennes, ou toutes pour l'encadrement. */
    public function scopeVisiblesPar(Builder $q, User $user): Builder
    {
        if ($user->estEncadrement()) {
            return $q;
        }

        return $q->where(function (Builder $w) use ($user) {
            $w->where('user_id', $user->id)
                ->orWhereHas('dossier.affectations', fn (Builder $a) => $a->where('user_id', $user->id));
        });
    }
}
