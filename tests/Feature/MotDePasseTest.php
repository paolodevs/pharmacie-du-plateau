<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\User;
use App\Notifications\ReinitialisationMotDePasse;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MotDePasseTest extends TestCase
{
    use RefreshDatabase;

    private const SOLIDE = 'unmotdepassesolide1';

    /* ---------- Mot de passe oublié ---------- */

    public function test_un_compte_actif_recoit_le_lien_et_la_reponse_ne_revele_rien(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'client@example.com']);

        $message = 'Si un compte correspond à cette adresse, un e-mail contenant un lien vient de lui être envoyé. Pensez à regarder vos courriers indésirables.';

        $this->post(route('password.email'), ['email' => 'client@example.com'])->assertSessionHas('status', $message);
        $this->post(route('password.email'), ['email' => 'personne@example.com'])->assertSessionHas('status', $message);

        Notification::assertSentTo($user, ReinitialisationMotDePasse::class);
        Notification::assertCount(1);
    }

    public function test_un_compte_desactive_ne_recoit_rien(): void
    {
        Notification::fake();
        User::factory()->inactif()->create(['email' => 'ferme@example.com']);

        $this->post(route('password.email'), ['email' => 'ferme@example.com'])->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_parcours_complet_oubli_puis_nouveau_mot_de_passe(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'client@example.com']);

        $this->post(route('password.email'), ['email' => 'client@example.com']);

        $token = null;
        Notification::assertSentTo($user, ReinitialisationMotDePasse::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => 'client@example.com']))->assertOk();

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'client@example.com',
            'password' => 'nouveaumotdepasse',
            'password_confirmation' => 'nouveaumotdepasse',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('nouveaumotdepasse', $user->fresh()->password));

        // Le lien ne marche qu'une seule fois.
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'client@example.com',
            'password' => 'encoreunautremdp',
            'password_confirmation' => 'encoreunautremdp',
        ])->assertSessionHasErrors('email');
    }

    public function test_un_faux_lien_est_refuse(): void
    {
        User::factory()->create(['email' => 'client@example.com']);

        $this->post(route('password.store'), [
            'token' => 'faux-jeton',
            'email' => 'client@example.com',
            'password' => 'nouveaumotdepasse',
            'password_confirmation' => 'nouveaumotdepasse',
        ])->assertSessionHasErrors('email');
    }

    public function test_le_personnel_doit_choisir_12_caracteres_et_l_oubli_est_journalise(): void
    {
        Notification::fake();
        $employe = User::factory()->employe()->create(['email' => 'marie@example.com']);
        $this->post(route('password.email'), ['email' => 'marie@example.com']);

        $token = null;
        Notification::assertSentTo($employe, ReinitialisationMotDePasse::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post(route('password.store'), [
            'token' => $token, 'email' => 'marie@example.com',
            'password' => 'court1234', 'password_confirmation' => 'court1234',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.store'), [
            'token' => $token, 'email' => 'marie@example.com',
            'password' => self::SOLIDE, 'password_confirmation' => self::SOLIDE,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('journal_actions', ['user_id' => $employe->id, 'action' => 'compte.mot_de_passe_oublie']);
    }

    /* ---------- Changer mon mot de passe ---------- */

    public function test_il_faut_etre_connecte_pour_changer_son_mot_de_passe(): void
    {
        $this->get(route('password.edit'))->assertRedirect(route('login'));
        $this->put(route('password.update'), [])->assertRedirect(route('login'));
    }

    public function test_changement_normal_d_un_client(): void
    {
        $user = User::factory()->create(); // mot de passe de la factory : "password"

        $this->actingAs($user)->get(route('password.edit'))->assertOk();

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'nouveaumotdepasse',
            'password_confirmation' => 'nouveaumotdepasse',
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertTrue(Hash::check('nouveaumotdepasse', $user->fresh()->password));
    }

    public function test_les_erreurs_de_changement(): void
    {
        $user = User::factory()->create();
        $base = ['current_password' => 'password', 'password' => 'nouveaumotdepasse', 'password_confirmation' => 'nouveaumotdepasse'];

        $this->actingAs($user)->put(route('password.update'), ['current_password' => 'mauvais'] + $base)->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put(route('password.update'), ['password_confirmation' => 'autre'] + $base)->assertSessionHasErrors('password');
        $this->actingAs($user)->put(route('password.update'), ['password' => 'password', 'password_confirmation' => 'password'] + $base)->assertSessionHasErrors('password');
        $this->actingAs($user)->put(route('password.update'), ['password' => 'court', 'password_confirmation' => 'court'] + $base)->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_le_personnel_a_besoin_de_12_caracteres_et_le_changement_est_journalise(): void
    {
        $employe = User::factory()->employe()->create();

        $this->actingAs($employe)->put(route('password.update'), [
            'current_password' => 'password', 'password' => 'huit8888', 'password_confirmation' => 'huit8888',
        ])->assertSessionHasErrors('password');

        $this->actingAs($employe)->put(route('password.update'), [
            'current_password' => 'password', 'password' => self::SOLIDE, 'password_confirmation' => self::SOLIDE,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('journal_actions', ['user_id' => $employe->id, 'action' => 'compte.mot_de_passe_change']);
        // jamais le mot de passe dans le journal
        $this->assertStringNotContainsString(self::SOLIDE, json_encode(JournalAction::all()->toArray()));
    }

    /* ---------- Mot de passe provisoire ---------- */

    public function test_un_mot_de_passe_provisoire_bloque_tout_sauf_le_changement(): void
    {
        $admin = User::factory()->admin()->create(['doit_changer_mot_de_passe' => true]);

        $this->actingAs($admin)->get(route('admin'))->assertRedirect(route('password.edit'));
        $this->actingAs($admin)->get(route('admin-comptes'))->assertRedirect(route('password.edit'));
        $this->actingAs($admin)->get(route('password.edit'))->assertOk();

        $this->actingAs($admin)->put(route('password.update'), [
            'current_password' => 'password', 'password' => self::SOLIDE, 'password_confirmation' => self::SOLIDE,
        ])->assertRedirect(route('admin'));

        $this->assertFalse($admin->fresh()->doit_changer_mot_de_passe);
        $this->actingAs($admin->fresh())->get(route('admin'))->assertOk();
    }

    public function test_on_peut_se_deconnecter_malgre_un_mot_de_passe_provisoire(): void
    {
        $admin = User::factory()->admin()->create(['doit_changer_mot_de_passe' => true]);

        $this->actingAs($admin)->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_un_compte_cree_par_l_admin_a_un_mot_de_passe_provisoire(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('comptes.store'), [
            'name' => 'Marie Vendeuse', 'email' => 'marie@example.com', 'role' => 'employe', 'password' => self::SOLIDE,
        ]);
        $this->assertTrue(User::where('email', 'marie@example.com')->first()->doit_changer_mot_de_passe);

        // Tant que la personne n'a pas choisi son mot de passe, l'admin peut en fixer un nouveau provisoire.
        $encoreProvisoire = User::factory()->employe()->create(['doit_changer_mot_de_passe' => true]);
        $this->actingAs($admin)->put(route('comptes.mot-de-passe', $encoreProvisoire), ['password' => self::SOLIDE])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::SOLIDE, $encoreProvisoire->fresh()->password));
        $this->assertTrue($encoreProvisoire->fresh()->doit_changer_mot_de_passe);

        // Une fois le mot de passe choisi par la personne, c'est refusé.
        $dejaChoisi = User::factory()->employe()->create();
        $this->actingAs($admin)->put(route('comptes.mot-de-passe', $dejaChoisi), ['password' => self::SOLIDE])->assertSessionHasErrors('compte');
        $this->assertFalse(Hash::check(self::SOLIDE, $dejaChoisi->fresh()->password));
    }

    public function test_l_admin_cree_par_le_seeder_a_un_mot_de_passe_provisoire(): void
    {
        config([
            'pharmacie.admin.nom' => 'Pharmacienne',
            'pharmacie.admin.email' => 'admin@example.com',
            'pharmacie.admin.mot_de_passe' => self::SOLIDE,
        ]);

        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@example.com')->first();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->doit_changer_mot_de_passe);
    }
}
