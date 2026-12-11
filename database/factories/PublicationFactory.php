<?php

namespace Database\Factories;

use App\Models\Publication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Publication>
 */
class PublicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'titre' => fake()->sentence(5),
            'resume' => fake()->sentence(),
            'contenu' => fake()->paragraphs(3, true),
            'statut' => 'brouillon',
            'publie_le' => null,
        ];
    }
}
