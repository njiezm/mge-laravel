<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

/**
 * Journal d'audit : qui a fait quoi, sur quel objet.
 */
class Journal
{
    public function ecrire(string $action, ?string $cibleType = null, ?int $cibleId = null, ?string $message = null, array $meta = []): void
    {
        try {
            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'action' => $action,
                'cible_type' => $cibleType,
                'cible_id' => $cibleId,
                'message' => $message,
                'meta' => $meta ?: null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Libellé lisible d'une action d'audit. */
    public static function libelle(string $action): string
    {
        return [
            'connexion' => 'Connexion',
            'deconnexion' => 'Déconnexion',
            'mdp_change' => 'Mot de passe changé',
            'statut' => 'Changement de statut',
            'dates' => 'Dates modifiées',
            'reaffectation' => 'Réaffectation',
            'ventilation' => 'Ventilation modifiée',
            'checklist' => 'Checklist mise à jour',
            'workflow' => 'Étape de workflow',
            'alerte_levee' => 'Alerte levée',
            'alerte_creee' => 'Alerte créée',
            'temps_saisi' => 'Temps saisi',
            'temps_import_csv' => 'Import CSV des temps',
            'commentaire' => 'Commentaire',
            'import_dossiers' => 'Import des dossiers',
            'export' => 'Export',
            'utilisateur_cree' => 'Compte créé',
            'utilisateur_modifie' => 'Compte modifié',
            'utilisateur_desactive' => 'Compte désactivé',
            'utilisateur_reactive' => 'Compte réactivé',
            'mdp_provisoire' => 'Mot de passe provisoire régénéré',
            'reglages' => 'Réglages modifiés',
            'reprise_mg_expertise' => 'Mise en place MG Expertise',
            'export_planifie' => 'Export planifié',
            'ia_activation' => 'IA activée / désactivée',
            'ia_cle' => 'Clé API IA',
            'ia_reglages' => 'Réglages de l\'IA',
            'ia_test' => 'Test de connexion IA',
            'ia_appel' => 'Appel à l\'IA',
        ][$action] ?? $action;
    }
}
