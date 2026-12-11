<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dossiers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('client');
            $table->string('groupe_client')->nullable();
            $table->string('type', 60)->nullable()->index();
            $table->string('portefeuille', 120)->nullable()->index();
            $table->date('date_reception')->nullable();
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->date('echeance')->nullable()->index();
            $table->decimal('heures_prevues', 8, 2)->default(0);
            // Cumul des temps réels (recalculé depuis temps_realises).
            $table->decimal('heures_realisees', 8, 2)->default(0);
            $table->string('statut', 30)->default('non_traite')->index();
            $table->string('etape_workflow', 30)->default('reception');
            $table->unsignedInteger('sla_heures')->default(48);
            $table->boolean('pieces_critiques_ok')->default(false);
            $table->unsignedSmallInteger('critere')->nullable();
            $table->timestamps();
            $table->index(['date_debut', 'date_fin']);
        });

        Schema::create('affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role_dossier', 20)->default('collaborateur');
            $table->decimal('heures_prevues', 8, 2)->default(0);
            $table->text('commentaire')->nullable();
            $table->timestamps();
            $table->unique(['dossier_id', 'user_id']);
            $table->index(['user_id', 'role_dossier']);
        });

        Schema::create('ventilations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('mois'); // premier jour du mois
            $table->decimal('heures', 8, 2)->default(0);
            $table->timestamps();
            $table->unique(['dossier_id', 'user_id', 'mois']);
            $table->index(['user_id', 'mois']);
        });

        Schema::create('ventilation_historiques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('mois');
            $table->decimal('ancienne_valeur', 8, 2)->default(0);
            $table->decimal('nouvelle_valeur', 8, 2)->default(0);
            $table->decimal('delta', 8, 2)->default(0);
            $table->text('justification')->nullable();
            $table->foreignId('modifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['dossier_id', 'created_at']);
        });

        Schema::create('temps_realises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->decimal('heures', 6, 2);
            $table->string('source', 20)->default('saisie'); // saisie, import_csv, suite_expert
            $table->string('commentaire')->nullable();
            $table->foreignId('saisi_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['dossier_id', 'date']);
            $table->index(['user_id', 'date']);
        });

        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained()->cascadeOnDelete();
            $table->string('categorie', 40);
            $table->string('libelle', 190);
            $table->boolean('obligatoire')->default(true);
            $table->boolean('fait')->default(false);
            $table->foreignId('fait_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fait_le')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['dossier_id', 'categorie', 'libelle']);
        });

        Schema::create('alertes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 30)->default('manuelle');
            $table->string('niveau', 20)->default('info');
            $table->string('titre', 160);
            $table->text('message')->nullable();
            // Clé de dédoublonnage des alertes automatiques.
            $table->string('cle', 160)->nullable()->index();
            $table->boolean('ouverte')->default(true)->index();
            $table->foreignId('creee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('levee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('levee_le')->nullable();
            $table->timestamps();
            $table->index(['ouverte', 'niveau']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('cible_type', 60)->nullable();
            $table->unsignedBigInteger('cible_id')->nullable();
            $table->text('message')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['cible_type', 'cible_id']);
        });

        Schema::create('exports_planifies', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120);
            $table->string('jeu', 40);       // dossiers, planning, charge, utilisateurs
            $table->string('format', 10);    // csv, xlsx, pdf
            $table->string('frequence', 20); // quotidien, hebdomadaire, mensuel
            $table->unsignedTinyInteger('jour')->nullable(); // 1-7 (hebdo) ou 1-28 (mensuel)
            $table->string('heure', 5)->default('08:00');
            $table->string('destinataires', 500);
            $table->boolean('actif')->default(true);
            $table->timestamp('dernier_envoi_at')->nullable();
            $table->timestamp('prochain_envoi_at')->nullable()->index();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('dossiers'); // dossiers, temps
            $table->string('fichier');
            $table->string('nom_original');
            $table->string('statut', 20)->default('apercu'); // apercu, en_attente, en_cours, termine, echoue
            $table->unsignedInteger('total_lignes')->default(0);
            $table->unsignedInteger('lignes_valides')->default(0);
            $table->unsignedInteger('lignes_erreurs')->default(0);
            $table->json('options')->nullable();
            $table->json('rapport')->nullable();
            $table->timestamp('termine_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['imports', 'exports_planifies', 'audit_logs', 'alertes', 'checklist_items', 'temps_realises',
            'ventilation_historiques', 'ventilations', 'affectations', 'dossiers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
