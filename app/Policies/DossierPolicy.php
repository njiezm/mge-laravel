<?php

namespace App\Policies;

use App\Models\Dossier;
use App\Models\User;

/**
 * Accès aux dossiers : l'encadrement voit et modifie tout ;
 * un collaborateur n'accède qu'aux dossiers sur lesquels il est affecté.
 */
class DossierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->actif;
    }

    public function view(User $user, Dossier $dossier): bool
    {
        return $user->estEncadrement() || $this->estAffecte($user, $dossier);
    }

    /** Statut, dates, checklist, workflow, temps, commentaire. */
    public function update(User $user, Dossier $dossier): bool
    {
        return $this->view($user, $dossier);
    }

    /** Réaffectation, levée d'alerte, ventilation : encadrement uniquement. */
    public function piloter(User $user, Dossier $dossier): bool
    {
        return $user->estEncadrement();
    }

    private function estAffecte(User $user, Dossier $dossier): bool
    {
        if ($dossier->relationLoaded('affectations')) {
            return $dossier->affectations->contains('user_id', $user->id);
        }

        return $dossier->affectations()->where('user_id', $user->id)->exists();
    }
}
