<?php

namespace App\Exports;

use App\Enums\RoleDossier;
use App\Models\Affectation;
use App\Models\Alerte;
use App\Models\Dossier;
use App\Models\User;
use App\Planification\AnalyseCharge;
use App\Support\Reglages;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Exports CSV, XLSX et PDF des jeux de données du planning.
 */
class ServiceExport
{
    public const JEUX = [
        'dossiers' => 'Dossiers',
        'planning' => 'Planning par intervenant',
        'charge' => 'Répartition de la charge',
        'alertes' => 'Alertes ouvertes',
        'utilisateurs' => 'Comptes utilisateurs',
    ];

    public const FORMATS = ['csv' => 'CSV', 'xlsx' => 'Excel (XLSX)', 'pdf' => 'PDF'];

    public function __construct(
        private readonly AnalyseCharge $charge,
        private readonly Reglages $reglages,
    ) {}

    /** @return array{titre:string,entetes:list<string>,lignes:list<list<mixed>>} */
    public function jeu(string $jeu): array
    {
        return match ($jeu) {
            'dossiers' => $this->dossiers(),
            'planning' => $this->planning(),
            'charge' => $this->repartition(),
            'alertes' => $this->alertes(),
            'utilisateurs' => $this->utilisateurs(),
            default => throw new \InvalidArgumentException("Jeu d'export inconnu : {$jeu}"),
        };
    }

    /** @return array{contenu:string,nom:string,mime:string} */
    public function generer(string $jeu, string $format): array
    {
        $donnees = $this->jeu($jeu);
        $base = sprintf('mg-planner-%s-%s', $jeu, now()->format('Ymd-Hi'));

        return match ($format) {
            'csv' => ['contenu' => $this->csv($donnees), 'nom' => "{$base}.csv", 'mime' => 'text/csv; charset=UTF-8'],
            'xlsx' => ['contenu' => $this->xlsx($donnees), 'nom' => "{$base}.xlsx", 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'pdf' => ['contenu' => $this->pdf($donnees), 'nom' => "{$base}.pdf", 'mime' => 'application/pdf'],
            default => throw new \InvalidArgumentException("Format inconnu : {$format}"),
        };
    }

    public function csv(array $d): string
    {
        $flux = fopen('php://temp', 'r+');
        fwrite($flux, "\xEF\xBB\xBF"); // BOM pour Excel
        fputcsv($flux, $d['entetes'], ';');
        foreach ($d['lignes'] as $l) {
            fputcsv($flux, array_map(fn ($v) => is_float($v) ? str_replace('.', ',', (string) $v) : $v, $l), ';');
        }
        rewind($flux);
        $contenu = stream_get_contents($flux);
        fclose($flux);

        return $contenu;
    }

    public function xlsx(array $d): string
    {
        $classeur = new Spreadsheet;
        $feuille = $classeur->getActiveSheet();
        $feuille->setTitle(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $d['titre']), 0, 31));
        $feuille->fromArray($d['entetes'], null, 'A1');
        if ($d['lignes']) {
            $feuille->fromArray($d['lignes'], null, 'A2', true);
        }
        $derniere = $feuille->getHighestColumn();
        $feuille->getStyle("A1:{$derniere}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $feuille->getStyle("A1:{$derniere}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2A3358');
        foreach (range(1, count($d['entetes'])) as $i) {
            $feuille->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
        $feuille->freezePane('A2');

        $flux = fopen('php://temp', 'r+');
        (new Xlsx($classeur))->save($flux);
        rewind($flux);
        $contenu = stream_get_contents($flux);
        fclose($flux);
        $classeur->disconnectWorksheets();

        return $contenu;
    }

    public function pdf(array $d): string
    {
        return Pdf::loadView('exports.pdf', ['d' => $d, 'cabinet' => $this->reglages->get('cabinet_nom')])
            ->setPaper('a4', 'landscape')
            ->output();
    }

    private function dossiers(): array
    {
        $lignes = [];
        Dossier::query()->with('affectations.user')->orderBy('code')->chunk(500, function ($lot) use (&$lignes) {
            foreach ($lot as $d) {
                $lignes[] = [
                    $d->code, $d->client, $d->groupe_client, $d->type, $d->portefeuille,
                    $d->intervenant(RoleDossier::Collaborateur)?->code,
                    $d->intervenant(RoleDossier::Chef)?->code,
                    $d->intervenant(RoleDossier::Associe)?->code,
                    $d->statut->libelle(), $d->etape_workflow->libelle(),
                    $d->date_debut?->format('d/m/Y'), $d->date_fin?->format('d/m/Y'), $d->echeance?->format('d/m/Y'),
                    (float) $d->heures_prevues, (float) $d->heures_realisees,
                    $d->pieces_critiques_ok ? 'Oui' : 'Non',
                ];
            }
        });

        return [
            'titre' => 'Dossiers',
            'entetes' => ['Code', 'Client', 'Groupe', 'Type', 'Portefeuille', 'Collaborateur', 'Chef de mission', 'Associé', 'Statut', 'Étape', 'Début', 'Fin', 'Échéance', 'Heures prévues', 'Heures réalisées', 'Pièces OK'],
            'lignes' => $lignes,
        ];
    }

    private function planning(): array
    {
        $lignes = Affectation::query()
            ->with(['user:id,nom,prenom,code', 'dossier:id,code,client,date_debut,date_fin,echeance,statut'])
            ->get()
            ->sortBy(fn (Affectation $a) => [$a->user?->nom, $a->dossier?->date_debut?->toDateString()])
            ->map(fn (Affectation $a) => [
                $a->user?->nom_complet, $a->user?->code, $a->role_dossier->libelle(),
                $a->dossier?->code, $a->dossier?->client,
                $a->dossier?->date_debut?->format('d/m/Y'), $a->dossier?->date_fin?->format('d/m/Y'), $a->dossier?->echeance?->format('d/m/Y'),
                $a->dossier?->statut->libelle(), (float) $a->heures_prevues, $a->commentaire,
            ])->values()->all();

        return [
            'titre' => 'Planning par intervenant',
            'entetes' => ['Intervenant', 'Code', 'Rôle', 'Dossier', 'Client', 'Début', 'Fin', 'Échéance', 'Statut', 'Heures prévues', 'Commentaire'],
            'lignes' => $lignes,
        ];
    }

    private function repartition(): array
    {
        $mois = $this->reglages->moisVentilation();
        $entetes = ['Collaborateur', 'Rôle'];
        foreach ($mois as $m) {
            $entetes[] = ucfirst($m->locale('fr')->translatedFormat('M Y')).' (h)';
            $entetes[] = 'Capacité';
        }
        $entetes[] = 'Total (h)';
        $entetes[] = 'Capacité totale';

        $lignes = $this->charge->repartition()->map(function (array $l) {
            $ligne = [$l['user']->nom_complet, $l['user']->role->libelle()];
            foreach ($l['mois'] as $v) {
                $ligne[] = $v['charge'];
                $ligne[] = $v['capacite'];
            }
            $ligne[] = $l['total'];
            $ligne[] = $l['capacite'];

            return $ligne;
        })->all();

        return ['titre' => 'Répartition de la charge', 'entetes' => $entetes, 'lignes' => $lignes];
    }

    private function alertes(): array
    {
        $lignes = Alerte::query()->ouvertes()->with(['dossier:id,code', 'user:id,nom,prenom'])->latest()->get()
            ->map(fn (Alerte $a) => [
                $a->created_at?->format('d/m/Y'), $a->niveau->libelle(), $a->type?->libelle(), $a->titre,
                $a->dossier?->code, $a->user?->nom_complet, $a->message,
            ])->all();

        return ['titre' => 'Alertes ouvertes', 'entetes' => ['Date', 'Niveau', 'Type', 'Titre', 'Dossier', 'Personne', 'Message'], 'lignes' => $lignes];
    }

    private function utilisateurs(): array
    {
        $lignes = User::query()->orderBy('nom')->get()->map(fn (User $u) => [
            $u->code, $u->nom, $u->prenom, $u->email, $u->role->libelle(), $u->actif ? 'Actif' : 'Désactivé',
            $u->temps_travail.' %', $u->derniere_connexion_at?->format('d/m/Y H:i'),
        ])->all();

        return ['titre' => 'Comptes utilisateurs', 'entetes' => ['Code', 'Nom', 'Prénom', 'E-mail', 'Rôle', 'État', 'Temps de travail', 'Dernière connexion'], 'lignes' => $lignes];
    }
}
