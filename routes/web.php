<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AideController;
use App\Http\Controllers\AlerteController;
use App\Http\Controllers\AssistantIaController;
use App\Http\Controllers\GuideFichierController;
use App\Http\Controllers\Auth;
use App\Http\Controllers\CalendrierController;
use App\Http\Controllers\DossierActionController;
use App\Http\Controllers\DossierController;
use App\Http\Controllers\EcheanceController;
use App\Http\Controllers\KanbanController;
use App\Http\Controllers\NouveautesController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\RepartitionController;
use App\Http\Controllers\TableauDeBordController;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tableau-de-bord');

// Application installable : page affichée par le service worker (public/sw.js) quand le réseau manque.
Route::view('/hors-ligne', 'hors-ligne')->name('hors-ligne');

// Authentification
// Guide public du fichier Excel annuel (accessible sans connexion).
Route::get('/guide-fichier-annuel', GuideFichierController::class)->name('guide-fichier');
Route::get('/guide-fichier-annuel/modele.xlsx', [GuideFichierController::class, 'modele'])->name('guide-fichier.modele');
Route::get('/guide-fichier-annuel/exemple.xlsx', [GuideFichierController::class, 'exemple'])->name('guide-fichier.exemple');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [Auth\ConnexionController::class, 'create'])->name('login');
    Route::post('/connexion', [Auth\ConnexionController::class, 'store'])->middleware('throttle:connexion')->name('login.store');
    Route::get('/mot-de-passe-oublie', [Auth\MotDePasseOublieController::class, 'create'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [Auth\MotDePasseOublieController::class, 'store'])->middleware('throttle:mot-de-passe-oublie')->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [Auth\ReinitialisationController::class, 'create'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [Auth\ReinitialisationController::class, 'store'])->name('password.update');
});

Route::middleware(['auth', 'compte'])->group(function () {
    Route::post('/deconnexion', [Auth\ConnexionController::class, 'destroy'])->name('logout');
    Route::get('/premiere-connexion', [Auth\PremiereConnexionController::class, 'edit'])->name('premiere-connexion');
    Route::put('/premiere-connexion', [Auth\PremiereConnexionController::class, 'update'])->name('premiere-connexion.update');

    Route::get('/tableau-de-bord', TableauDeBordController::class)->name('tableau-de-bord');

    // Planning
    Route::get('/planning', [PlanningController::class, 'global'])->name('planning.global');
    Route::get('/mon-planning', [PlanningController::class, 'mien'])->name('planning.mien');
    Route::get('/planning/donnees', [PlanningController::class, 'donnees'])->name('planning.donnees');
    Route::get('/calendrier', [CalendrierController::class, 'index'])->name('calendrier');
    Route::get('/calendrier/evenements', [CalendrierController::class, 'evenements'])->name('calendrier.evenements');
    Route::get('/kanban', KanbanController::class)->name('kanban');

    // Dossiers
    Route::get('/dossiers', [DossierController::class, 'index'])->name('dossiers.index');
    Route::get('/dossiers/{dossier}', [DossierController::class, 'show'])->name('dossiers.show');
    Route::controller(DossierActionController::class)->prefix('/dossiers/{dossier}')->name('dossiers.')->group(function () {
        Route::patch('/statut', 'statut')->name('statut');
        Route::patch('/dates', 'dates')->name('dates');
        Route::patch('/workflow', 'workflow')->name('workflow');
        Route::patch('/checklist', 'checklist')->name('checklist');
        Route::patch('/commentaire', 'commentaire')->name('commentaire');
        Route::post('/temps', 'temps')->name('temps');
        Route::patch('/reaffecter', 'reaffecter')->name('reaffecter');
        Route::patch('/ventilation', 'ventilation')->name('ventilation');
        Route::get('/suggestions', 'suggestions')->name('suggestions');
        Route::post('/alertes', 'alerte')->name('alertes.store');
    });

    // Aide, visite guidée et nouveautés (tous les rôles)
    Route::get('/aide', [AideController::class, 'index'])->name('aide');
    Route::get('/aide/guide.pdf', [AideController::class, 'pdf'])->name('aide.pdf');
    Route::post('/aide/visite-vue', [AideController::class, 'visiteVue'])->name('aide.visite-vue');
    Route::get('/nouveautes', NouveautesController::class)->name('nouveautes');

    // Alertes
    Route::get('/alertes', [AlerteController::class, 'index'])->name('alertes.index');
    Route::patch('/alertes/{alerte}/lever', [AlerteController::class, 'lever'])->name('alertes.lever');

    // Encadrement (chef, associé, admin)
    Route::middleware('role:chef,associe,admin')->group(function () {
        Route::get('/echeances', EcheanceController::class)->name('echeances');
        Route::get('/repartition', RepartitionController::class)->name('repartition');

        // Assistant IA du tableau de bord (Claude) : appels facturés, donc limités.
        Route::post('/ia/synthese', [AssistantIaController::class, 'synthese'])->middleware('throttle:ia')->name('ia.synthese');
        Route::post('/ia/question', [AssistantIaController::class, 'question'])->middleware('throttle:ia')->name('ia.question');
    });

    // Administration
    Route::middleware('role:admin')->prefix('/admin')->name('admin.')->group(function () {
        Route::get('/utilisateurs', [Admin\UtilisateurController::class, 'index'])->name('utilisateurs.index');
        Route::get('/utilisateurs/creer', [Admin\UtilisateurController::class, 'create'])->name('utilisateurs.create');
        Route::post('/utilisateurs', [Admin\UtilisateurController::class, 'store'])->name('utilisateurs.store');
        Route::get('/utilisateurs/{utilisateur}/modifier', [Admin\UtilisateurController::class, 'edit'])->name('utilisateurs.edit');
        Route::put('/utilisateurs/{utilisateur}', [Admin\UtilisateurController::class, 'update'])->name('utilisateurs.update');
        Route::patch('/utilisateurs/{utilisateur}/activation', [Admin\UtilisateurController::class, 'activation'])->name('utilisateurs.activation');
        Route::patch('/utilisateurs/{utilisateur}/mot-de-passe', [Admin\UtilisateurController::class, 'motDePasse'])->name('utilisateurs.mot-de-passe');

        Route::get('/reglages', [Admin\ReglageController::class, 'edit'])->name('reglages.edit');
        Route::put('/reglages', [Admin\ReglageController::class, 'update'])->name('reglages.update');
        Route::put('/reglages/ia', [Admin\ReglageIaController::class, 'update'])->name('reglages.ia.update');
        Route::post('/reglages/ia/tester', [Admin\ReglageIaController::class, 'tester'])->middleware('throttle:ia')->name('reglages.ia.tester');
        Route::delete('/reglages/ia/cle', [Admin\ReglageIaController::class, 'supprimerCle'])->name('reglages.ia.cle.destroy');

        Route::get('/statistiques', Admin\StatistiqueController::class)->name('statistiques');

        Route::get('/imports', [Admin\ImportController::class, 'index'])->name('imports.index');
        Route::post('/imports', [Admin\ImportController::class, 'store'])->name('imports.store');
        Route::get('/imports/modele', [Admin\ImportController::class, 'modele'])->name('imports.modele');
        Route::get('/imports/{import}', [Admin\ImportController::class, 'show'])->name('imports.show');
        Route::get('/imports/{import}/progression', [Admin\ImportController::class, 'progression'])->name('imports.progression');
        Route::post('/imports/{import}/relancer', [Admin\ImportController::class, 'relancer'])->name('imports.relancer');
        Route::post('/imports/{import}/confirmer', [Admin\ImportController::class, 'confirmer'])->name('imports.confirmer');
        Route::post('/imports-temps', [Admin\ImportController::class, 'temps'])->name('imports.temps');

        Route::get('/exports', [Admin\ExportController::class, 'index'])->name('exports.index');
        Route::get('/exports/telecharger', [Admin\ExportController::class, 'telecharger'])->name('exports.telecharger');
        Route::post('/exports-planifies', [Admin\ExportPlanifieController::class, 'store'])->name('exports-planifies.store');
        Route::patch('/exports-planifies/{exportPlanifie}', [Admin\ExportPlanifieController::class, 'basculer'])->name('exports-planifies.basculer');
        Route::post('/exports-planifies/{exportPlanifie}/envoyer', [Admin\ExportPlanifieController::class, 'envoyer'])->name('exports-planifies.envoyer');
        Route::delete('/exports-planifies/{exportPlanifie}', [Admin\ExportPlanifieController::class, 'destroy'])->name('exports-planifies.destroy');

        Route::get('/journal', Admin\JournalController::class)->name('journal');
        Route::post('/planification/analyser', [Admin\ReglageController::class, 'analyser'])->name('planification.analyser');
    });
});
