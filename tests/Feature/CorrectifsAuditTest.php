<?php

namespace Tests\Feature;

use App\Models\Garde;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorrectifsAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_inscription_est_limitee_en_nombre_d_essais(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('register.store'), [])->assertSessionHasErrors();
        }

        $this->post(route('register.store'), [])->assertStatus(429);
    }

    public function test_la_page_connexion_pro_renvoie_vers_la_connexion(): void
    {
        $this->get('/connexion-pro')->assertRedirect('/connexion');
    }

    public function test_le_seeder_ne_promeut_jamais_un_compte_existant_qui_n_est_pas_admin(): void
    {
        $client = User::factory()->create(['email' => 'client@example.com']);
        $employe = User::factory()->employe()->create(['email' => 'employe@example.com']);

        foreach ([$client, $employe] as $cible) {
            config([
                'pharmacie.admin.email' => $cible->email,
                'pharmacie.admin.mot_de_passe' => 'unmotdepassesolide1',
            ]);

            $this->seed(AdminSeeder::class);

            $this->assertSame($cible->role, $cible->fresh()->role, 'Le rôle ne doit pas changer.');
        }
    }

    public function test_le_seeder_reactive_un_admin_existant_sans_toucher_son_mot_de_passe(): void
    {
        $admin = User::factory()->admin()->inactif()->create(['email' => 'admin@example.com']);
        $ancien = $admin->password;

        config([
            'pharmacie.admin.email' => 'admin@example.com',
            'pharmacie.admin.mot_de_passe' => 'unautremotdepasse12',
        ]);

        $this->seed(AdminSeeder::class);

        $admin->refresh();
        $this->assertTrue($admin->actif);
        $this->assertSame($ancien, $admin->password);
    }

    public function test_les_horaires_invalides_n_enregistrent_rien(): void
    {
        $admin = User::factory()->admin()->create();

        $horaires = [];
        foreach (range(1, 7) as $jour) {
            $horaires[$jour] = ['ouvert' => '1', 'ouverture' => '08:00', 'fermeture' => '19:00'];
        }
        $horaires[7] = ['ouvert' => '1', 'ouverture' => '18:00', 'fermeture' => '09:00']; // invalide

        $this->actingAs($admin)->put(route('horaires.update'), ['horaires' => $horaires])->assertSessionHasErrors();

        $this->assertDatabaseCount('horaires', 0);
    }

    public function test_la_generation_de_gardes_reste_correcte(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('gardes.generer'), ['debut' => '2027-01-04', 'nombre' => 3])->assertSessionHas('status');

        $this->assertSame(3, Garde::count());
        $this->assertDatabaseHas('journal_actions', ['action' => 'gardes.generees', 'user_id' => $admin->id]);
    }
}
