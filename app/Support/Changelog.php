<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Lecture de CHANGELOG.md (format Keep a Changelog) pour la page Nouveautés.
 */
class Changelog
{
    public static function chemin(): string
    {
        return base_path('CHANGELOG.md');
    }

    /** Contenu converti en HTML, sans le titre ni le préambule. */
    public static function html(): string
    {
        if (! File::exists(self::chemin())) {
            return '';
        }
        $texte = File::get(self::chemin());
        // On garde à partir de la première version (## [x.y.z]).
        $debut = strpos($texte, "\n## ");
        $texte = $debut === false ? $texte : substr($texte, $debut + 1);

        return Str::markdown($texte, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** Date de la version courante, lue dans le changelog (« ## [1.0.0] - 2026-12-11 »). */
    public static function dateVersion(string $version): ?string
    {
        if (! File::exists(self::chemin())) {
            return null;
        }
        if (preg_match('/^## \['.preg_quote($version, '/').'\] - (\d{4}-\d{2}-\d{2})/m', File::get(self::chemin()), $m)) {
            return $m[1];
        }

        return null;
    }
}
