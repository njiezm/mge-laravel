<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\ReinitialisationMotDePasse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property Role $role
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nom', 'prenom', 'code', 'email', 'password', 'role', 'actif',
        'doit_changer_mdp', 'temps_travail', 'derniere_connexion_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'actif' => 'boolean',
            'doit_changer_mdp' => 'boolean',
            'temps_travail' => 'integer',
            'derniere_connexion_at' => 'datetime',
        ];
    }

    public function getNomCompletAttribute(): string
    {
        return trim(($this->prenom ? $this->prenom.' ' : '').$this->nom);
    }

    public function getInitialesAttribute(): string
    {
        $p = $this->prenom ? mb_substr($this->prenom, 0, 1) : '';

        return mb_strtoupper($p.mb_substr($this->nom, 0, 1));
    }

    public function estEncadrement(): bool
    {
        return $this->role->estEncadrement();
    }

    public function estAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    public function dossiers(): BelongsToMany
    {
        return $this->belongsToMany(Dossier::class, 'affectations')
            ->withPivot(['role_dossier', 'heures_prevues', 'commentaire'])
            ->withTimestamps();
    }

    public function ventilations(): HasMany
    {
        return $this->hasMany(Ventilation::class);
    }

    public function alertes(): HasMany
    {
        return $this->hasMany(Alerte::class);
    }

    public function scopeActifs(Builder $q): Builder
    {
        return $q->where('actif', true);
    }

    /** Utilisateurs qui portent des dossiers (hors admin). */
    public function scopeProduction(Builder $q): Builder
    {
        return $q->where('role', '!=', Role::Admin->value);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ReinitialisationMotDePasse($token));
    }
}
