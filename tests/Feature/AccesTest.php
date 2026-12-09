<?php

namespace Tests\Feature;

use App\Models\Garde;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_est_renvoye_vers_la_connexion_sur_les_pages_de_gestion(): void
    {
        foreach (['/admin', '/admin-planning', '/journal-actions', '/admin-comptes', '/file-pro'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_un_client_n_a_pas_acces_a_la_gestion(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')->assertForbidden();
    }

    public function test_un_employe_voit_l_espace_pro_mais_pas_la_gestion(): void
    {
        $employe = User::factory()->employe()->create();

        $this->actingAs($employe)->get('/file-pro')->assertOk();
        $this->actingAs($employe)->get('/admin')->assertForbidden();
        $this->actingAs($employe)->get('/admin-planning')->assertForbidden();
    }

    public function test_l_admin_ouvre_les_pages_de_gestion(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['/admin', '/admin-planning', '/journal-actions', '/admin-catalogue'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_un_visiteur_ne_peut_pas_creer_de_garde(): void
    {
        $this->post(route('gardes.store'), ['debut' => '2027-01-04', 'fin' => '2027-01-10'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('gardes', 0);
    }

    public function test_un_client_ne_peut_pas_supprimer_une_garde(): void
    {
        $garde = Garde::create(['debut' => '2027-01-04', 'fin' => '2027-01-10']);

        $this->actingAs(User::factory()->create())
            ->delete(route('gardes.destroy', $garde))
            ->assertForbidden();

        $this->assertDatabaseCount('gardes', 1);
    }

    public function test_un_compte_desactive_est_deconnecte_a_la_requete_suivante(): void
    {
        $user = User::factory()->inactif()->create();

        $this->actingAs($user)->get('/espace-client')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_un_compte_desactive_ne_peut_pas_se_connecter(): void
    {
        $user = User::factory()->inactif()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
