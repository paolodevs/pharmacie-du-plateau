<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\Poste;
use App\Models\User;
use Database\Seeders\PosteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function employe(?array $permissions = null): User
    {
        $u = User::factory()->employe()->create();
        $u->permissions = $permissions;
        $u->save();

        return $u;
    }

    public function test_l_admin_a_tous_les_acces_et_le_client_aucun(): void
    {
        $this->assertContains('horaires.gerer', $this->admin()->permissionsEffectives());
        $this->assertSame([], User::factory()->create()->permissionsEffectives());
    }

    public function test_un_employe_sans_choix_ne_peut_que_repondre_aux_demandes(): void
    {
        $e = $this->employe(null);

        $this->assertSame(['demandes.repondre'], $e->permissionsEffectives());
        $this->actingAs($e)->get(route('admin-planning'))->assertForbidden();
        $this->actingAs($e)->get(route('journal-actions'))->assertForbidden();
        $this->actingAs($e)->get(route('admin-publications'))->assertForbidden();
    }

    public function test_un_acces_coche_ouvre_la_page_correspondante_seulement(): void
    {
        $e = $this->employe(['horaires.gerer']);

        $this->actingAs($e)->get(route('admin-planning'))->assertOk();
        $this->actingAs($e)->get(route('journal-actions'))->assertForbidden();
    }

    public function test_les_pages_d_administration_restent_reservees_a_l_admin(): void
    {
        $e = $this->employe(\App\Support\Permissions::cles()); // même avec tous les accès cochés

        foreach (['admin', 'admin-comptes', 'admin-postes', 'admin-clients'] as $page) {
            $this->actingAs($e)->get(route($page))->assertForbidden();
        }
    }

    public function test_le_menu_ne_montre_que_les_pages_autorisees(): void
    {
        $e = $this->employe(['horaires.gerer']);

        $this->actingAs($e)->get(route('admin-planning'))
            ->assertSee(route('admin-planning'), false)
            ->assertDontSee(route('admin-comptes'), false)
            ->assertDontSee(route('journal-actions'), false);
    }

    public function test_un_compte_desactive_n_a_aucun_acces(): void
    {
        $e = User::factory()->employe()->inactif()->create();
        $e->permissions = ['horaires.gerer'];
        $e->save();

        $this->actingAs($e)->get(route('admin-planning'))->assertStatus(302); // refusé par VerifierCompteActif (déconnexion)
    }

    public function test_la_creation_applique_les_acces_du_poste(): void
    {
        $poste = Poste::create(['nom' => 'Test', 'permissions' => ['horaires.gerer', 'journal.voir']]);

        $this->actingAs($this->admin())->post(route('comptes.store'), [
            'name' => 'Nouvelle', 'email' => 'nouvelle@example.com', 'role' => 'employe',
            'poste_id' => $poste->id, 'password' => 'unmotdepassesolide1',
        ])->assertSessionHasNoErrors();

        $u = User::where('email', 'nouvelle@example.com')->first();
        $this->assertSame($poste->id, $u->poste_id);
        $this->assertSame(['horaires.gerer', 'journal.voir'], $u->permissions);
    }

    public function test_l_admin_regle_les_acces_d_un_employe_et_c_est_journalise(): void
    {
        $poste = Poste::create(['nom' => 'Caissier', 'permissions' => []]);
        $e = $this->employe(['demandes.repondre']);

        $this->actingAs($this->admin())->put(route('comptes.acces', $e), [
            'poste_id' => $poste->id,
            'permissions' => ['horaires.gerer', 'invente.hacker'],
        ])->assertSessionHasErrors('permissions.1');

        $this->actingAs($this->admin())->put(route('comptes.acces', $e), [
            'poste_id' => $poste->id,
            'permissions' => ['horaires.gerer'],
        ])->assertSessionHasNoErrors();

        $e->refresh();
        $this->assertSame(['horaires.gerer'], $e->permissions); // « demandes.repondre » décoché = droit retiré
        $this->assertFalse($e->aPermission('demandes.repondre'));
        $this->assertSame($poste->id, $e->poste_id);
        $this->assertDatabaseHas('journal_actions', ['action' => 'compte.acces_modifies', 'cible_id' => $e->id]);
    }

    public function test_les_acces_ne_se_reglent_ni_pour_soi_ni_pour_un_admin_ni_un_client(): void
    {
        $admin = $this->admin();
        $autreAdmin = User::factory()->admin()->create();
        $client = User::factory()->create();

        foreach ([$admin, $autreAdmin, $client] as $cible) {
            $this->actingAs($admin)->put(route('comptes.acces', $cible), ['permissions' => ['horaires.gerer']])
                ->assertSessionHasErrors('compte');
        }
        $this->assertNull($client->fresh()->permissions);
    }

    public function test_seul_l_admin_regle_les_acces(): void
    {
        $cible = $this->employe();
        $intrus = $this->employe(\App\Support\Permissions::cles());

        $this->actingAs($intrus)->put(route('comptes.acces', $cible), ['permissions' => ['journal.voir']])->assertForbidden();
        $this->assertNull($cible->fresh()->permissions);
    }

    public function test_gestion_des_postes(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('postes.store'), ['nom' => 'Livreur', 'permissions' => ['demandes.repondre']])->assertSessionHasNoErrors();
        $poste = Poste::where('nom', 'Livreur')->firstOrFail();

        $this->actingAs($admin)->post(route('postes.store'), ['nom' => 'Livreur'])->assertSessionHasErrors('nom');
        $this->actingAs($admin)->put(route('postes.update', $poste), ['nom' => 'Coursier', 'permissions' => []])->assertSessionHasNoErrors();
        $this->assertSame('Coursier', $poste->fresh()->nom);

        $e = $this->employe(['horaires.gerer']);
        $e->poste_id = $poste->id;
        $e->save();

        $this->actingAs($admin)->delete(route('postes.destroy', $poste))->assertSessionHasNoErrors();
        $e->refresh();
        $this->assertNull($e->poste_id);
        $this->assertSame(['horaires.gerer'], $e->permissions); // les accès restent
    }

    public function test_les_postes_de_depart_et_leur_relance_sans_doublon(): void
    {
        $this->seed(PosteSeeder::class);
        $this->seed(PosteSeeder::class);

        foreach (['Pharmacienne titulaire', 'Préparateur', 'Caissier', 'Vendeur', 'Stagiaire', 'Oscillaire', 'Stagiaire oscillaire'] as $nom) {
            $this->assertSame(1, Poste::where('nom', $nom)->count(), $nom);
        }
    }

    public function test_les_pages_de_gestion_s_affichent_pour_l_admin(): void
    {
        $this->seed(PosteSeeder::class);
        $admin = $this->admin();
        $this->employe();

        $this->actingAs($admin)->get(route('admin-postes'))->assertOk()->assertSee('Stagiaire oscillaire');
        $this->actingAs($admin)->get(route('admin-comptes'))->assertOk()->assertSee('Poste et accès');
    }

    public function test_le_lien_gestion_apparait_selon_les_droits(): void
    {
        $this->actingAs($this->employe(['journal.voir']))->get(route('home'))->assertSee('Gestion');
        $this->actingAs($this->employe(null))->get(route('home'))->assertDontSee('>Gestion<', false);
    }

    public function test_seule_l_admin_voit_tous_les_plannings_par_defaut(): void
    {
        $a = Poste::create(['nom' => 'Caissier', 'permissions' => []]);
        $b = Poste::create(['nom' => 'Stagiaire', 'permissions' => []]);

        $this->assertEqualsCanonicalizing([$a->id, $b->id], $this->admin()->postesPlanningVisibles());

        $e = $this->employe();
        $e->poste_id = $a->id;
        $e->planning_postes = [$b->id]; // même si une valeur traîne, un poste ordinaire ne voit rien
        $e->save();
        $this->assertSame([], $e->fresh()->postesPlanningVisibles());
    }

    public function test_un_poste_de_direction_voit_seulement_les_plannings_choisis(): void
    {
        $direction = Poste::create(['nom' => 'Responsable', 'direction' => true, 'permissions' => []]);
        $a = Poste::create(['nom' => 'Caissier', 'permissions' => []]);
        $b = Poste::create(['nom' => 'Stagiaire', 'permissions' => []]);
        $e = $this->employe();

        $this->actingAs($this->admin())->put(route('comptes.acces', $e), [
            'poste_id' => $direction->id,
            'permissions' => [],
            'planning_postes' => [$a->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$a->id], $e->fresh()->postesPlanningVisibles());
        $this->assertNotContains($b->id, $e->fresh()->postesPlanningVisibles());
    }

    public function test_les_plannings_ne_s_accordent_pas_a_un_poste_ordinaire(): void
    {
        $ordinaire = Poste::create(['nom' => 'Vendeur', 'permissions' => []]);
        $a = Poste::create(['nom' => 'Caissier', 'permissions' => []]);
        $e = $this->employe();

        $this->actingAs($this->admin())->put(route('comptes.acces', $e), [
            'poste_id' => $ordinaire->id,
            'planning_postes' => [$a->id],
        ])->assertSessionHasNoErrors();

        $this->assertNull($e->fresh()->planning_postes);
        $this->assertSame([], $e->fresh()->postesPlanningVisibles());
    }

    public function test_les_postes_de_direction_de_depart(): void
    {
        $this->seed(PosteSeeder::class);

        $this->assertTrue(Poste::where('nom', 'Pharmacienne titulaire')->first()->direction);
        $this->assertTrue(Poste::where('nom', 'Responsable du personnel')->first()->direction);
        $this->assertFalse(Poste::where('nom', 'Stagiaire')->first()->direction);
    }

    public function test_l_admin_marque_un_poste_comme_poste_de_direction(): void
    {
        $this->actingAs($this->admin())->post(route('postes.store'), ['nom' => 'Chef', 'direction' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(Poste::where('nom', 'Chef')->first()->direction);
    }
}
