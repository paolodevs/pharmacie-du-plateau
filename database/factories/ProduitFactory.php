<?php

namespace Database\Factories;

use App\Models\Produit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produit>
 */
class ProduitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'categorie' => 'catalogue',
            'nom' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'format' => null,
            'prix_fcfa' => null,
            'visible' => true,
            'position' => 0,
        ];
    }
}
