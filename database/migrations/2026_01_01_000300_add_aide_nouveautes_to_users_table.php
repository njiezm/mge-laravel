<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mémorise, par utilisateur, la visite guidée déjà vue
 * et la dernière version des nouveautés consultée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('visite_vue_at')->nullable()->after('derniere_connexion_at');
            $table->string('nouveautes_vues_version', 20)->nullable()->after('visite_vue_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['visite_vue_at', 'nouveautes_vues_version']);
        });
    }
};
