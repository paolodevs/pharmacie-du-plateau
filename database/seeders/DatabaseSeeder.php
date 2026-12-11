<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de départ : horaires habituels et postes. Le compte administrateur se crée à part,
     * volontairement : php artisan db:seed --class=AdminSeeder  (après avoir rempli ADMIN_* dans .env)
     */
    public function run(): void
    {
        $this->call(HoraireSeeder::class);
        $this->call(PosteSeeder::class);
        $this->call(PublicationSeeder::class);
        $this->call(ProduitSeeder::class);
    }
}
