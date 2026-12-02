<?php

namespace Database\Seeders;
use App\Models\Horaire;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;


class HoraireSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
{
    foreach (range(1, 6) as $jour) {
        Horaire::updateOrCreate(
            ['jour' => $jour],
            ['ouvert' => true, 'ouverture' => '08:00', 'fermeture' => '22:00']
        );
    }
    Horaire::updateOrCreate(
        ['jour' => 7],
        ['ouvert' => false, 'ouverture' => null, 'fermeture' => null]
    );
}
}
