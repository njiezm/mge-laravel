<?php

namespace App\Ia;

use App\Support\Reglages;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Réglages de la couche IA, rangés dans la table « reglages » comme les réglages de saison.
 *
 * La clé API est chiffrée avec la clé de l'application (APP_KEY) avant d'être
 * enregistrée : elle n'apparaît jamais en clair en base, dans le cache ou à l'écran.
 * Seuls ses 4 derniers caractères sont affichés pour la reconnaître.
 */
class ReglagesIa
{
    public const ACTIVE = 'ia_active';

    public const CLE = 'ia_cle_api';

    public const MODELE = 'ia_modele';

    public const NOMS_DOSSIERS = 'ia_noms_dossiers';

    public function __construct(private readonly Reglages $reglages) {}

    public function active(): bool
    {
        return (bool) $this->reglages->get(self::ACTIVE, false);
    }

    /** IA activée et clé enregistrée : on peut appeler Claude. */
    public function utilisable(): bool
    {
        return $this->active() && $this->cle() !== null;
    }

    public function aUneCle(): bool
    {
        return $this->cle() !== null;
    }

    /** Clé API en clair, pour l'en-tête de l'appel uniquement. Null si absente ou illisible. */
    public function cle(): ?string
    {
        $chiffree = $this->reglages->get(self::CLE, '');
        if (! is_string($chiffree) || $chiffree === '') {
            return null;
        }
        try {
            $cle = Crypt::decryptString($chiffree);
        } catch (DecryptException) {
            // APP_KEY changée depuis l'enregistrement : la clé est à ressaisir.
            return null;
        }

        return $cle !== '' ? $cle : null;
    }

    /** « ••••abcd » : seule forme sous laquelle la clé est montrée. */
    public function cleMasquee(): ?string
    {
        $cle = $this->cle();

        return $cle === null ? null : '••••'.mb_substr($cle, -4);
    }

    public function modele(): string
    {
        $modele = (string) $this->reglages->get(self::MODELE, '');

        return array_key_exists($modele, self::modeles()) ? $modele : array_key_first(self::modeles());
    }

    /** Option « Envoyer les noms des dossiers à l'IA » (désactivée par défaut). */
    public function envoyerNomsDossiers(): bool
    {
        return (bool) $this->reglages->get(self::NOMS_DOSSIERS, false);
    }

    /** @return array<string,string> identifiant => libellé */
    public static function modeles(): array
    {
        return (array) config('ia.modeles');
    }

    /** @param array{active?:bool,modele?:string,noms_dossiers?:bool} $valeurs */
    public function enregistrer(array $valeurs): void
    {
        $a = [];
        if (array_key_exists('active', $valeurs)) {
            $a[self::ACTIVE] = (bool) $valeurs['active'];
        }
        if (array_key_exists('modele', $valeurs)) {
            $a[self::MODELE] = $valeurs['modele'];
        }
        if (array_key_exists('noms_dossiers', $valeurs)) {
            $a[self::NOMS_DOSSIERS] = (bool) $valeurs['noms_dossiers'];
        }
        $this->reglages->enregistrer($a);
    }

    public function enregistrerCle(string $cle): void
    {
        $this->reglages->enregistrer([self::CLE => Crypt::encryptString(trim($cle))]);
    }

    public function supprimerCle(): void
    {
        $this->reglages->enregistrer([self::CLE => null]);
    }
}
