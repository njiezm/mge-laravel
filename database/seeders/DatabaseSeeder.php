<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * En local : jeu de démonstration fictif (Cabinet Démo).
     * Ailleurs : rien par défaut ; le paramétrage réel se charge avec
     * « php artisan db:seed --class=MgExpertiseSeeder ».
     */
    public function run(): void
    {
        if (app()->environment(['local', 'demo'])) {
            $this->call(DemoSeeder::class);

            return;
        }

        $this->command?->warn('Aucun seeder lancé hors environnement local. Utilisez --class=DemoSeeder ou --class=MgExpertiseSeeder.');
    }
}
