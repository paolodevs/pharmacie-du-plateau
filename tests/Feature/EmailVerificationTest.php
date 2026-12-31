<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerificationAdresseEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_client_non_verifie_ne_peut_pas_acceder_aux_pages_client(): void
    {
        $client = User::factory()->unverified()->create();

        $this->actingAs($client)
            ->get(route('espace-client'))
            ->assertRedirect(route('verification.notice'));
        $this->get(route('profil'))->assertRedirect(route('verification.notice'));
        $this->get(route('mes-commandes'))->assertRedirect(route('verification.notice'));
        $this->get(route('mes-demandes'))->assertRedirect(route('verification.notice'));
        $this->get(route('messagerie'))->assertRedirect(route('verification.notice'));
        $this->post(route('mes-demandes.store'), [])->assertRedirect(route('verification.notice'));
    }

    public function test_un_client_non_verifie_est_redirige_vers_le_parcours_apres_connexion(): void
    {
        $client = User::factory()->unverified()->create();

        $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect(route('verification.notice'));

        $this->assertAuthenticatedAs($client);
    }

    public function test_un_client_deja_verifie_ne_recoit_pas_un_nouveau_lien_a_la_connexion(): void
    {
        Notification::fake();
        $client = User::factory()->create();

        $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect(route('espace-client'));

        Notification::assertNothingSent();
    }

    public function test_un_lien_valide_verifie_le_client_et_ne_peut_servir_une_seconde_fois(): void
    {
        $client = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $client->id,
            'hash' => sha1($client->getEmailForVerification()),
        ]);

        $this->get($url)->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect($url);
        $this->get($url)
            ->assertRedirect(route('espace-client'));
        $this->assertNotNull($client->fresh()->email_verified_at);

        $this->get($url)->assertGone();
    }

    public function test_un_lien_expire_est_refuse(): void
    {
        $client = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $client->id,
            'hash' => sha1($client->getEmailForVerification()),
        ]);

        $this->actingAs($client)->get($url)->assertForbidden();

        $this->assertNull($client->fresh()->email_verified_at);
    }

    public function test_un_lien_signe_pour_un_autre_compte_est_refuse(): void
    {
        $client = User::factory()->unverified()->create();
        $autreClient = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $client->id,
            'hash' => sha1($client->getEmailForVerification()),
        ]);

        $this->actingAs($autreClient)->get($url)->assertForbidden();

        $this->assertNull($autreClient->fresh()->email_verified_at);
    }

    public function test_un_client_peut_demander_un_nouveau_lien(): void
    {
        Notification::fake();
        $client = User::factory()->unverified()->create();

        $this->actingAs($client)->get(route('verification.notice'))->assertOk();
        $this->post(route('verification.send'))->assertRedirect(route('verification.notice'));

        Notification::assertSentTo($client, VerificationAdresseEmail::class);
    }

    public function test_la_demande_de_renvoi_est_limitee(): void
    {
        Notification::fake();
        $client = User::factory()->unverified()->create();
        $this->actingAs($client)->get(route('verification.notice'))->assertOk();

        for ($tentative = 0; $tentative < 6; $tentative++) {
            $this->post(route('verification.send'))->assertRedirect();
        }

        $this->post(route('verification.send'))->assertTooManyRequests();
    }

    public function test_un_employe_non_verifie_n_est_pas_bloque_par_la_verification_client(): void
    {
        $employe = User::factory()->employe()->unverified()->create();

        $this->actingAs($employe)->get(route('file-pro'))->assertOk();
    }
}
