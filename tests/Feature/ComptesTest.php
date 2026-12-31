<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComptesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create(['name' => 'Admin Test']);
    }

    public function test_l_admin_voit_la_liste_et_peut_filtrer(): void
    {
        User::factory()->employe()->create(['name' => 'Aminata Employee']);
        User::factory()->create(['name' => 'Zoe Cliente']);

        $this->actingAs($this->admin())
            ->get(route('admin-comptes', ['q' => 'Aminata']))
            ->assertOk()
            ->assertSee('Aminata Employee')
            ->assertDontSee('Zoe Cliente');
    }

    public function test_seul_l_admin_gere_les_comptes(): void
    {
        $cible = User::factory()->create();

        foreach ([User::factory()->employe()->create(), User::factory()->create()] as $intrus) {
            $this->actingAs($intrus)->get(route('admin-comptes'))->assertForbidden();
            $this->actingAs($intrus)->post(route('comptes.store'), [
                'name' => 'X', 'email' => 'x@example.com', 'role' => 'admin', 'password' => 'unmotdepassesolide1',
            ])->assertForbidden();
            $this->actingAs($intrus)->put(route('comptes.desactiver', $cible))->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
        $this->assertTrue($cible->fresh()->actif);
    }

    public function test_l_admin_cree_un_employe_et_c_est_journalise(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('comptes.store'), [
            'name' => 'Marie Vendeuse',
            'email' => 'marie@example.com',
            'role' => 'employe',
            'password' => 'unmotdepassesolide1',
        ])->assertSessionHas('status');

        $marie = User::where('email', 'marie@example.com')->first();
        $this->assertSame('employe', $marie->role);
        $this->assertTrue($marie->actif);
        $this->assertNotNull($marie->email_verified_at);
        $this->assertTrue(Hash::check('unmotdepassesolide1', $marie->password));
        $this->assertDatabaseHas('journal_actions', ['action' => 'compte.cree', 'user_id' => $admin->id, 'cible_id' => $marie->id]);
    }

    public function test_la_creation_refuse_un_mot_de_passe_court_un_doublon_et_un_role_inconnu(): void
    {
        $admin = $this->admin();
        $base = ['name' => 'Test', 'email' => 'test@example.com', 'role' => 'employe', 'password' => 'unmotdepassesolide1'];

        $this->actingAs($admin)->post(route('comptes.store'), ['password' => 'court'] + $base)->assertSessionHasErrors('password');
        $this->actingAs($admin)->post(route('comptes.store'), ['email' => $admin->email] + $base)->assertSessionHasErrors('email');
        $this->actingAs($admin)->post(route('comptes.store'), ['role' => 'superadmin'] + $base)->assertSessionHasErrors('role');
        $this->actingAs($admin)->post(route('comptes.store'), ['role' => 'client'] + $base)->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_changement_de_role(): void
    {
        $admin = $this->admin();
        $employe = User::factory()->employe()->create();

        $this->actingAs($admin)->put(route('comptes.role', $employe), ['role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertSame('admin', $employe->fresh()->role);
        $this->assertDatabaseHas('journal_actions', ['action' => 'compte.role_modifie', 'cible_id' => $employe->id]);

        $this->actingAs($admin)->put(route('comptes.role', $employe), ['role' => 'dieu'])->assertSessionHasErrors('role');
        $this->assertSame('admin', $employe->fresh()->role);
    }

    public function test_l_admin_ne_peut_pas_modifier_son_propre_compte(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('comptes.desactiver', $admin))->assertSessionHasErrors('compte');
        $this->actingAs($admin)->put(route('comptes.role', $admin), ['role' => 'client'])->assertSessionHasErrors('compte');
        $this->actingAs($admin)->put(route('comptes.mot-de-passe', $admin), ['password' => 'unmotdepassesolide1'])->assertSessionHasErrors('compte');

        $admin->refresh();
        $this->assertTrue($admin->actif);
        $this->assertSame('admin', $admin->role);
    }

    public function test_desactivation_puis_reactivation(): void
    {
        $admin = $this->admin();
        $employe = User::factory()->employe()->create();

        $this->actingAs($admin)->put(route('comptes.desactiver', $employe));
        $this->assertFalse($employe->fresh()->actif);
        $this->assertDatabaseHas('journal_actions', ['action' => 'compte.desactive', 'cible_id' => $employe->id]);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $employe->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)->put(route('comptes.reactiver', $employe));
        $this->assertTrue($employe->fresh()->actif);
        $this->assertDatabaseHas('journal_actions', ['action' => 'compte.reactive', 'cible_id' => $employe->id]);
    }

    public function test_reinitialisation_du_mot_de_passe(): void
    {
        $admin = $this->admin();
        $employe = User::factory()->employe()->create(['doit_changer_mot_de_passe' => true]); // mot de passe encore provisoire

        $this->actingAs($admin)
            ->put(route('comptes.mot-de-passe', $employe), ['password' => 'nouveaumotdepasse12'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nouveaumotdepasse12', $employe->fresh()->password));
        $this->assertDatabaseHas('journal_actions', ['action' => 'compte.mot_de_passe_reinitialise', 'cible_id' => $employe->id]);
        // le mot de passe ne doit apparaître nulle part dans le journal
        $this->assertStringNotContainsString('nouveaumotdepasse12', json_encode(JournalAction::all()->toArray()));

        $this->actingAs($admin)
            ->put(route('comptes.mot-de-passe', $employe), ['password' => 'court'])
            ->assertSessionHasErrors('password');
    }

    /* ---------- Étape 4 : le personnel seulement ---------- */

    public function test_la_liste_des_comptes_ne_montre_que_le_personnel(): void
    {
        User::factory()->employe()->create(['name' => 'Aminata Employee']);
        User::factory()->create(['name' => 'Zoe Cliente']);

        $this->actingAs($this->admin())->get(route('admin-comptes'))
            ->assertOk()
            ->assertSee('Aminata Employee')
            ->assertDontSee('Zoe Cliente');
    }

    public function test_l_admin_ne_peut_pas_agir_sur_un_client_depuis_l_ecran_du_personnel(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create();
        $ancienMotDePasse = $client->password;

        $this->actingAs($admin)->put(route('comptes.role', $client), ['role' => 'admin'])->assertSessionHasErrors('compte');
        $this->actingAs($admin)->put(route('comptes.desactiver', $client))->assertSessionHasErrors('compte');
        $this->actingAs($admin)->put(route('comptes.mot-de-passe', $client), ['password' => 'unmotdepassesolide1'])->assertSessionHasErrors('compte');
        $this->actingAs($admin)->delete(route('comptes.supprimer', $client))->assertSessionHasErrors('compte');

        $client->refresh();
        $this->assertSame('client', $client->role);
        $this->assertTrue($client->actif);
        $this->assertSame($ancienMotDePasse, $client->password);
    }

    public function test_on_ne_peut_pas_donner_le_role_client_a_un_membre_du_personnel(): void
    {
        $employe = User::factory()->employe()->create();

        $this->actingAs($this->admin())->put(route('comptes.role', $employe), ['role' => 'client'])->assertSessionHasErrors('role');
        $this->assertSame('employe', $employe->fresh()->role);
    }

    public function test_suppression_d_un_compte_du_personnel_seulement_apres_desactivation(): void
    {
        $admin = $this->admin();
        $employe = User::factory()->employe()->create(['name' => 'Marie Vendeuse', 'email' => 'marie@example.com']);

        // Actif : refusé
        $this->actingAs($admin)->delete(route('comptes.supprimer', $employe))->assertSessionHasErrors('compte');
        $this->assertDatabaseHas('users', ['id' => $employe->id]);

        // Désactivé : accepté
        $this->actingAs($admin)->put(route('comptes.desactiver', $employe));
        $this->actingAs($admin)->delete(route('comptes.supprimer', $employe))->assertSessionHas('status');
        $this->assertDatabaseMissing('users', ['id' => $employe->id]);

        $this->assertDatabaseHas('journal_actions', ['action' => 'compte.supprime', 'user_id' => $admin->id]);
    }

    public function test_le_journal_garde_le_nom_sans_e_mail_de_l_auteur_supprime(): void
    {
        $admin = $this->admin();
        $employe = User::factory()->employe()->create(['name' => 'Marie Vendeuse', 'email' => 'marie@example.com']);

        // Une action de Marie, faite avant sa suppression
        $this->actingAs($employe)->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'marie@example.com', 'password' => 'password']);
        $this->post(route('logout'));

        $this->actingAs($admin)->put(route('comptes.desactiver', $employe));
        $this->actingAs($admin)->delete(route('comptes.supprimer', $employe));

        $this->assertDatabaseHas('journal_actions', ['action' => 'connexion', 'user_id' => null, 'auteur' => 'Marie Vendeuse']);
        $this->assertDatabaseHas('journal_actions', [
            'action' => 'compte.supprime',
            'details' => json_encode(['nom' => 'Marie Vendeuse', 'role' => 'employe']),
        ]);
        $this->assertStringNotContainsString('marie@example.com', json_encode(JournalAction::all()->toArray()));
        $this->actingAs($admin)->get(route('journal-actions'))->assertOk()->assertSee('Marie Vendeuse')->assertDontSee('marie@example.com');
    }

    public function test_l_admin_ne_peut_pas_se_supprimer_et_seul_l_admin_supprime(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->delete(route('comptes.supprimer', $admin))->assertSessionHasErrors('compte');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $cible = User::factory()->employe()->inactif()->create();
        foreach ([User::factory()->employe()->create(), User::factory()->create()] as $intrus) {
            $this->actingAs($intrus)->delete(route('comptes.supprimer', $cible))->assertForbidden();
        }
        $this->assertDatabaseHas('users', ['id' => $cible->id]);
    }

    public function test_l_admin_ne_peut_plus_changer_le_mot_de_passe_apres_le_choix_de_la_personne(): void
    {
        $admin = $this->admin();
        $employe = User::factory()->employe()->create(); // a déjà choisi son mot de passe
        $ancien = $employe->password;

        $this->actingAs($admin)
            ->put(route('comptes.mot-de-passe', $employe), ['password' => 'unmotdepassesolide1'])
            ->assertSessionHasErrors('compte');

        $this->assertSame($ancien, $employe->fresh()->password);
        $this->assertFalse($employe->fresh()->doit_changer_mot_de_passe);

        $this->actingAs($admin)->get(route('admin-comptes'))->assertOk()->assertSee('seule elle peut le changer');
    }
}
