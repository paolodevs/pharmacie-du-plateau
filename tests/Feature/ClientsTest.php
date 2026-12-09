<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientsTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_clients_masque_l_adresse_e_mail(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Zoe Cliente', 'email' => 'zoe.secrete@example.com']);
        User::factory()->employe()->create(['name' => 'Aminata Employee']);

        $this->actingAs($admin)->get(route('admin-clients'))
            ->assertOk()
            ->assertSee('Zoe Cliente')
            ->assertSee('z***@example.com')
            ->assertDontSee('zoe.secrete@example.com')
            ->assertDontSee('Aminata Employee');
    }

    public function test_les_clients_supprimes_ne_sont_pas_listes(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create(['name' => 'Zoe Cliente']);
        $client->fermerLeCompte();

        $this->actingAs($admin)->get(route('admin-clients'))->assertOk()->assertDontSee('Zoe Cliente');
    }

    public function test_seul_l_admin_voit_les_clients(): void
    {
        $client = User::factory()->create();

        foreach ([User::factory()->employe()->create(), User::factory()->create()] as $intrus) {
            $this->actingAs($intrus)->get(route('admin-clients'))->assertForbidden();
            $this->actingAs($intrus)->put(route('clients.suspendre', $client))->assertForbidden();
        }
        $this->assertTrue($client->fresh()->actif);
    }

    public function test_suspension_puis_reactivation_d_un_client(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();

        $this->actingAs($admin)->put(route('clients.suspendre', $client))->assertSessionHas('status');
        $this->assertFalse($client->fresh()->actif);
        $this->assertDatabaseHas('journal_actions', ['action' => 'client.suspendu', 'cible_id' => $client->id, 'user_id' => $admin->id]);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)->put(route('clients.reactiver', $client));
        $this->assertTrue($client->fresh()->actif);
        $this->assertDatabaseHas('journal_actions', ['action' => 'client.reactive', 'cible_id' => $client->id]);
    }

    public function test_la_suspension_ne_marche_pas_sur_le_personnel(): void
    {
        $admin = User::factory()->admin()->create();
        $employe = User::factory()->employe()->create();

        $this->actingAs($admin)->put(route('clients.suspendre', $employe))->assertNotFound();
        $this->assertTrue($employe->fresh()->actif);
    }
}
