<?php

namespace App\Models;

use App\Enums\EtapeWorkflow;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property StatutDossier $statut
 * @property EtapeWorkflow $etape_workflow
 */
class Dossier extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'client', 'groupe_client', 'type', 'portefeuille', 'date_reception',
        'date_debut', 'date_fin', 'echeance', 'heures_prevues', 'heures_realisees',
        'statut', 'etape_workflow', 'sla_heures', 'pieces_critiques_ok', 'critere',
    ];

    protected function casts(): array
    {
        return [
            'date_reception' => 'date',
            'date_debut' => 'date',
            'date_fin' => 'date',
            'echeance' => 'date',
            'heures_prevues' => 'float',
            'heures_realisees' => 'float',
            'statut' => StatutDossier::class,
            'etape_workflow' => EtapeWorkflow::class,
            'sla_heures' => 'integer',
            'pieces_critiques_ok' => 'boolean',
            'critere' => 'integer',
        ];
    }

    protected $attributes = [
        'statut' => 'non_traite',
        'etape_workflow' => 'reception',
    ];

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    public function utilisateurs(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'affectations')
            ->withPivot(['role_dossier', 'heures_prevues', 'commentaire'])
            ->withTimestamps();
    }

    public function ventilations(): HasMany
    {
        return $this->hasMany(Ventilation::class);
    }

    public function historiqueVentilation(): HasMany
    {
        return $this->hasMany(VentilationHistorique::class)->latest('created_at');
    }

    public function temps(): HasMany
    {
        return $this->hasMany(TempsRealise::class);
    }

    public function checklist(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position')->orderBy('id');
    }

    public function alertes(): HasMany
    {
        return $this->hasMany(Alerte::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'cible_id')->where('cible_type', 'dossier');
    }

    /** Affectation principale pour un rôle (collaborateur, chef, associé). */
    public function affectationPour(RoleDossier $role): ?Affectation
    {
        return $this->affectations->first(fn (Affectation $a) => $a->role_dossier === $role);
    }

    public function intervenant(RoleDossier $role): ?User
    {
        return $this->affectationPour($role)?->user;
    }

    /** Ratio heures réalisées / heures prévues (null si pas de prévision). */
    public function ratioHeures(): ?float
    {
        return $this->heures_prevues > 0 ? round($this->heures_realisees / $this->heures_prevues, 3) : null;
    }

    public function estEnRetard(): bool
    {
        if ($this->statut === StatutDossier::EnRetard) {
            return true;
        }
        $limite = $this->echeance ?? $this->date_fin;

        return ! $this->statut->estTermine() && $limite !== null && $limite->lt(today());
    }

    public function scopeActifs(Builder $q): Builder
    {
        return $q->where('statut', '!=', StatutDossier::LiasseEnvoyee->value);
    }

    public function scopeVisiblesPar(Builder $q, User $user): Builder
    {
        if ($user->estEncadrement()) {
            return $q;
        }

        return $q->whereHas('affectations', fn (Builder $a) => $a->where('user_id', $user->id));
    }

    public function scopeAffecteA(Builder $q, int $userId): Builder
    {
        return $q->whereHas('affectations', fn (Builder $a) => $a->where('user_id', $userId));
    }
}
