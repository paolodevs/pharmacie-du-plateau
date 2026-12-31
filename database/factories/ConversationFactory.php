<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => User::factory(),
            'responsable_id' => null,
            'statut' => 'envoyee',
            'fermee_par_id' => null,
            'fermee_par_role' => null,
            'fermee_le' => null,
        ];
    }
}
