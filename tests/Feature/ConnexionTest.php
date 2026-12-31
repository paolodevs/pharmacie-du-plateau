<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\User;
use App\Notifications\VerificationAdresseEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ConnexionTest extends TestCase
{
    use RefreshDatabase;

    public function test_chaque_role_arrive_sur_son_accueil(): void
    {
        $cas = [
            [User::factory()->admin(), 'admin'],
            [User::factory()->employe(), 'file-pro'],
            [User::factory(), 'espace-client'],
        ];

        foreach ($cas as [$fabrique, $route]) {
            $user = $fabrique->create();

            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route($route));

            $this->post(route('logout'));
        }
    }

    public function test_la_connexion_du_personnel_est_journalisee_pas_celle_d_un_client(): void
    {
        $client = User::factory()->create();
        $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password']);
        $this->assertDatabaseCount('journal_actions', 0);
        $this->post(route('logout'));

        $employe = User::factory()->employe()->create();
        $this->post(route('login.store'), ['email' => $employe->email, 'password' => 'password']);

        $this->assertDatabaseHas('journal_actions', ['action' => 'connexion', 'user_id' => $employe->id]);
        $this->assertNotNull($employe->fresh()->derniere_connexion);
    }

    public function test_l_inscription_cree_toujours_un_client_meme_si_le_formulaire_demande_admin(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Pirate',
            'email' => 'pirate@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'accepte_conditions' => '1',
            'role' => 'admin',
            'actif' => 0,
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'pirate@example.com')->first();
        $this->assertSame('client', $user->role);
        $this->assertTrue($user->actif);
        $this->assertNotNull($user->conditions_acceptees_le);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerificationAdresseEmail::class);
    }

    public function test_l_inscription_exige_d_accepter_les_conditions(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Sans Case',
            'email' => 'sans@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
        ])->assertSessionHasErrors('accepte_conditions');

        $this->assertDatabaseMissing('users', ['email' => 'sans@example.com']);
    }

    public function test_un_mauvais_mot_de_passe_est_refuse(): void
    {
        $user = User::factory()->admin()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'faux'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, JournalAction::count());
    }
}
