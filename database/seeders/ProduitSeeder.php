<?php

namespace Database\Seeders;

use App\Models\Produit;
use Illuminate\Database\Seeder;

class ProduitSeeder extends Seeder
{
    public function run(): void
    {
        $produits = [
            ['categorie' => 'catalogue', 'nom' => 'Savon dermatologique', 'position' => 1],
            ['categorie' => 'catalogue', 'nom' => 'Gel nettoyant visage', 'position' => 2],
            ['categorie' => 'catalogue', 'nom' => 'Lait corporel', 'position' => 3],
            ['categorie' => 'catalogue', 'nom' => 'Écran solaire', 'position' => 4],
            ['categorie' => 'catalogue', 'nom' => 'Baume à lèvres', 'position' => 5],
            ['categorie' => 'catalogue', 'nom' => 'Shampooing dermatologique', 'position' => 6],
            ['categorie' => 'catalogue', 'nom' => 'Masques chirurgicaux', 'position' => 7],
            ['categorie' => 'catalogue', 'nom' => 'Gants médicaux', 'position' => 8],
            ['categorie' => 'catalogue', 'nom' => 'Compresses', 'position' => 9],
            ['categorie' => 'catalogue', 'nom' => 'Sparadrap', 'position' => 10],
            ['categorie' => 'catalogue', 'nom' => 'Sérum physiologique', 'position' => 11],
            ['categorie' => 'catalogue', 'nom' => 'Alcool médical', 'position' => 12],
            ['categorie' => 'miel', 'nom' => 'Miel, 1 litre', 'format' => '1 litre', 'prix_fcfa' => 3500, 'position' => 1],
            ['categorie' => 'miel', 'nom' => 'Miel, demi-litre', 'format' => 'demi-litre', 'prix_fcfa' => 1750, 'position' => 2],
            ['categorie' => 'miel', 'nom' => 'Cire d’abeille et miel, 400 g', 'format' => '400 g', 'prix_fcfa' => 1000, 'position' => 3],
            ['categorie' => 'miel', 'nom' => 'Cire d’abeille et miel, 850 g', 'format' => '850 g', 'prix_fcfa' => 2000, 'position' => 4],
        ];

        foreach ($produits as $donnees) {
            $categorie = $donnees['categorie'];
            $nom = $donnees['nom'];
            unset($donnees['categorie']);

            if (Produit::query()->where('categorie', $categorie)->where('nom', $nom)->exists()) {
                continue;
            }

            $produit = new Produit($donnees);
            $produit->forceFill(['categorie' => $categorie])->save();

            if ($categorie === 'miel' && ($produit->format !== null || $produit->prix_fcfa !== null)) {
                $produit->formats()->create([
                    'format' => $produit->format,
                    'prix_fcfa' => $produit->prix_fcfa,
                ]);
            }
        }
    }
}
