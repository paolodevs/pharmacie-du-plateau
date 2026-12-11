<?php

namespace Database\Seeders;

use App\Models\Poste;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

/**
 * Postes de départ. L'administratrice peut les renommer, en ajouter ou en retirer (menu « Postes »).
 * Les accès indiqués sont seulement ceux cochés d'office : elle les ajuste pour chaque employé.
 * Relancer ce seeder n'écrase pas les accès déjà modifiés : il ne crée que les postes manquants.
 */
class PosteSeeder extends Seeder
{
    public function run(): void
    {
        $base = Permissions::defautEmploye();

        $postes = [
            'Pharmacienne titulaire' => Permissions::cles(),
            'Responsable du personnel' => [...$base, 'horaires.gerer'],
            'Préparateur' => $base,
            'Caissier' => $base,
            'Vendeur' => $base,
            'Auxiliaire' => $base,
            'Stagiaire' => $base,
            'Oscillaire' => $base,
            'Stagiaire oscillaire' => $base,
        ];

        foreach ($postes as $nom => $permissions) {
            Poste::firstOrCreate(['nom' => $nom], [
                'permissions' => Permissions::nettoyer($permissions),
                'direction' => in_array($nom, ['Pharmacienne titulaire', 'Responsable du personnel'], true),
            ]);
        }
    }
}
