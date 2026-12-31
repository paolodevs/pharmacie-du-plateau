<?php

namespace Tests\Feature;

use App\Models\ComptesArchive;
use App\Models\User;
use App\Notifications\VerificationAdresseEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_il_faut_etre_connecte(): void
    {
        $this->get(route('profil'))->assertRedirect(route('login'));
        $this->put(route('profil.update'), [])->assertRedirect(route('login'));
        $this->delete(route('profil.destroy'), [])->assertRedirect(route('login'));
    }

    public function test_le_client_modifie_son_nom_sans_mot_de_passe(): void
    {
        $client = User::factory()->create(['name' => 'Ancien Nom', 'email' => 'zoe@example.com']);

        $this->actingAs($client)->put(route('profil.update'), ['name' => 'Nouveau Nom', 'email' => 'zoe@example.com'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nouveau Nom', $client->fresh()->name);
    }

    public function test_changer_l_e_mail_demande_le_mot_de_passe(): void
    {
        Notification::fake();
        $client = User::factory()->create(['email' => 'zoe@example.com']);

        $this->actingAs($client)->put(route('profil.update'), ['name' => 'Zoe', 'email' => 'nouvelle@example.com'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($client)->put(route('profil.update'), ['name' => 'Zoe', 'email' => 'nouvelle@example.com', 'current_password' => 'faux'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame('zoe@example.com', $client->fresh()->email);

        $this->actingAs($client)->put(route('profil.update'), ['name' => 'Zoe', 'email' => 'nouvelle@example.com', 'current_password' => 'password'])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame('nouvelle@example.com', $client->fresh()->email);
        $this->assertNull($client->fresh()->email_verified_at);
        Notification::assertSentTo($client, VerificationAdresseEmail::class);
    }

    public function test_l_e_mail_d_un_autre_compte_est_refuse(): void
    {
        User::factory()->create(['email' => 'pris@example.com']);
        $client = User::factory()->create();

        $this->actingAs($client)->put(route('profil.update'), ['name' => 'Zoe', 'email' => 'pris@example.com', 'current_password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_le_formulaire_ne_peut_pas_changer_le_role(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)->put(route('profil.update'), ['name' => 'Zoe', 'email' => $client->email, 'role' => 'admin', 'actif' => 0]);

        $this->assertSame('client', $client->fresh()->role);
        $this->assertTrue($client->fresh()->actif);
    }

    public function test_le_personnel_n_utilise_pas_ces_actions(): void
    {
        $employe = User::factory()->employe()->create(['name' => 'Marie']);

        $this->actingAs($employe)->get(route('profil'))->assertOk();
        $this->actingAs($employe)->put(route('profil.update'), ['name' => 'Autre', 'email' => $employe->email])->assertForbidden();
        $this->actingAs($employe)->delete(route('profil.destroy'), ['mot_de_passe_suppression' => 'password'])->assertForbidden();

        $this->assertSame('Marie', $employe->fresh()->name);
        $this->assertNull($employe->fresh()->supprime_le);
    }

    public function test_la_suppression_demande_le_mot_de_passe(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)->delete(route('profil.destroy'), [])->assertSessionHasErrors('mot_de_passe_suppression');
        $this->actingAs($client)->delete(route('profil.destroy'), ['mot_de_passe_suppression' => 'faux'])->assertSessionHasErrors('mot_de_passe_suppression');

        $this->assertNull($client->fresh()->supprime_le);
        $this->assertDatabaseCount('comptes_archives', 0);
    }

    public function test_la_suppression_ferme_le_compte_et_archive_l_identite(): void
    {
        $client = User::factory()->create(['name' => 'Zoe Cliente', 'email' => 'zoe@example.com']);

        $this->actingAs($client)->delete(route('profil.destroy'), ['mot_de_passe_suppression' => 'password'])
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // Le compte est verrouillé et anonymisé côté site...
        $client->refresh();
        $this->assertSame('Compte supprimé', $client->name);
        $this->assertNotSame('zoe@example.com', $client->email);
        $this->assertFalse($client->actif);
        $this->assertNotNull($client->supprime_le);

        // ... et l'identité est conservée à l'écart pour la traçabilité.
        $archive = ComptesArchive::where('user_id', $client->id)->first();
        $this->assertSame('Zoe Cliente', $archive->nom);
        $this->assertSame('zoe@example.com', $archive->email);
        $this->assertTrue($archive->conserver_jusqu_au->greaterThan(now()->addYears(4)));

        // Plus de connexion possible, ni avec l'ancienne adresse ni avec l'ancien mot de passe.
        $this->post(route('login.store'), ['email' => 'zoe@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_un_client_supprime_peut_se_reinscrire_avec_la_meme_adresse(): void
    {
        Notification::fake();
        $client = User::factory()->create(['email' => 'zoe@example.com']);
        $this->actingAs($client)->delete(route('profil.destroy'), ['mot_de_passe_suppression' => 'password']);

        $this->post(route('register.store'), [
            'name' => 'Zoe Nouvelle',
            'email' => 'zoe@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'accepte_conditions' => '1',
        ])->assertRedirect(route('verification.notice'));

        $nouveau = User::where('email', 'zoe@example.com')->first();
        $this->assertNotSame($client->id, $nouveau->id);
        $this->assertTrue(Hash::check('motdepasse1', $nouveau->password));
        $this->assertNull($nouveau->email_verified_at);
        $this->assertDatabaseCount('comptes_archives', 1);
    }

    public function test_la_commande_anonymise_les_archives_arrivees_a_echeance(): void
    {
        $perimee = ComptesArchive::create([
            'user_id' => 1, 'nom' => 'Ancien Client', 'email' => 'ancien@example.com', 'role' => 'client',
            'supprime_le' => now()->subYears(6), 'conserver_jusqu_au' => now()->subDay(),
        ]);
        $recente = ComptesArchive::create([
            'user_id' => 2, 'nom' => 'Client Recent', 'email' => 'recent@example.com', 'role' => 'client',
            'supprime_le' => now(), 'conserver_jusqu_au' => now()->addYears(5),
        ]);

        $this->artisan('comptes:anonymiser')->assertSuccessful();

        $perimee->refresh();
        $this->assertNull($perimee->nom);
        $this->assertNull($perimee->email);
        $this->assertNotNull($perimee->anonymise_le);

        $recente->refresh();
        $this->assertSame('Client Recent', $recente->nom);
        $this->assertNull($recente->anonymise_le);
    }

    public function test_les_pages_publiques_du_consentement_existent(): void
    {
        $this->get(route('conditions'))->assertOk()->assertSee('Conditions d’utilisation');
        $this->get(route('confidentialite'))->assertOk();
        $this->get(route('register'))->assertOk()->assertSee('accepte_conditions', false);
    }
}
