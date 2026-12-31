<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Models\JournalAction;
use App\Models\User;
use Database\Seeders\PosteSeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemandesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function client(): User
    {
        return User::factory()->create(['name' => 'Cliente Test']);
    }

    private function employe(?array $permissions = null): User
    {
        $u = User::factory()->employe()->create();
        $u->permissions = $permissions;
        $u->save();

        return $u;
    }

    private function demande(User $client, array $attrs = []): Demande
    {
        $d = new Demande;
        $d->forceFill(array_merge(['user_id' => $client->id, 'type' => 'ordonnance', 'message' => 'Bonjour', 'statut' => 'nouvelle'], $attrs))->save();

        return $d;
    }

    private function avecFichier(User $client, string $nom = 'ordonnances/test.pdf'): Demande
    {
        Storage::disk('local')->put($nom, 'contenu');

        return $this->demande($client, ['ordonnance_chemin' => $nom, 'ordonnance_mime' => 'application/pdf']);
    }

    /* ---------- Côté client ---------- */

    public function test_le_client_envoie_une_ordonnance_en_fichier_prive(): void
    {
        $client = $this->client();

        $this->actingAs($client)->post(route('mes-demandes.store'), [
            'type' => 'ordonnance',
            'message' => 'Merci',
            'ordonnance' => UploadedFile::fake()->create('mon-ordonnance.pdf', 100, 'application/pdf'),
            'consentement' => '1',
        ])->assertRedirect(route('mes-demandes'))->assertSessionHasNoErrors();

        $d = Demande::firstOrFail();
        $this->assertSame('nouvelle', $d->statut);
        $this->assertSame($client->id, $d->user_id);
        $this->assertStringStartsWith('ordonnances/', $d->ordonnance_chemin);
        $this->assertStringNotContainsString('mon-ordonnance', $d->ordonnance_chemin); // nom d'origine non conservé
        Storage::disk('local')->assertExists($d->ordonnance_chemin);
    }

    public function test_les_types_de_fichier_non_autorises_sont_refuses(): void
    {
        $this->actingAs($this->client())->post(route('mes-demandes.store'), [
            'type' => 'ordonnance',
            'ordonnance' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            'consentement' => '1',
        ])->assertSessionHasErrors('ordonnance');

        $this->actingAs($this->client())->post(route('mes-demandes.store'), [
            'type' => 'ordonnance',
            'ordonnance' => UploadedFile::fake()->create('gros.pdf', 6000, 'application/pdf'),
            'consentement' => '1',
        ])->assertSessionHasErrors('ordonnance');

        $this->assertSame(0, Demande::count());
    }

    public function test_un_fichier_demande_le_consentement(): void
    {
        $this->actingAs($this->client())->post(route('mes-demandes.store'), [
            'type' => 'ordonnance',
            'ordonnance' => UploadedFile::fake()->create('o.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('consentement');

        $this->assertSame(0, Demande::count());
    }

    public function test_une_demande_vide_est_refusee(): void
    {
        $client = $this->client();

        $this->actingAs($client)->post(route('mes-demandes.store'), ['type' => 'ordonnance'])->assertSessionHasErrors('message');
        $this->actingAs($client)->post(route('mes-demandes.store'), ['type' => 'disponibilite'])->assertSessionHasErrors('message');
        $this->actingAs($client)->post(route('mes-demandes.store'), ['type' => 'autre', 'message' => 'x'])->assertSessionHasErrors('type');
    }

    public function test_une_disponibilite_en_texte_seul_et_le_fichier_est_ignore(): void
    {
        $this->actingAs($this->client())->post(route('mes-demandes.store'), [
            'type' => 'disponibilite',
            'message' => 'Paracétamol 500',
            'ordonnance' => UploadedFile::fake()->create('o.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $d = Demande::firstOrFail();
        $this->assertNull($d->ordonnance_chemin);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_le_nombre_de_demandes_en_attente_est_limite(): void
    {
        $client = $this->client();
        foreach (range(1, 10) as $i) {
            $this->demande($client);
        }

        $this->actingAs($client)->post(route('mes-demandes.store'), ['type' => 'disponibilite', 'message' => 'x'])->assertSessionHasErrors('type');
    }

    public function test_le_client_ne_voit_que_ses_demandes_et_ne_retire_que_les_siennes(): void
    {
        $moi = $this->client();
        $autre = $this->client();
        $mienne = $this->demande($moi, ['message' => 'MA-DEMANDE']);
        $sienne = $this->demande($autre, ['message' => 'SA-DEMANDE']);

        $this->actingAs($moi)->get(route('mes-demandes'))->assertOk()->assertSee('MA-DEMANDE')->assertDontSee('SA-DEMANDE');
        $this->actingAs($moi)->delete(route('mes-demandes.destroy', $sienne))->assertNotFound();
        $this->assertNotNull($sienne->fresh());

        $this->actingAs($moi)->delete(route('mes-demandes.destroy', $mienne))->assertSessionHasNoErrors();
        $this->assertNull($mienne->fresh());
    }

    public function test_retirer_sa_demande_supprime_aussi_le_fichier_mais_pas_pendant_le_traitement(): void
    {
        $client = $this->client();
        $d = $this->avecFichier($client);
        $chemin = $d->ordonnance_chemin;

        $d->forceFill(['statut' => 'en_cours', 'prise_par_id' => $this->employe()->id])->save();
        $this->actingAs($client)->delete(route('mes-demandes.destroy', $d))->assertSessionHasErrors('demande');
        Storage::disk('local')->assertExists($chemin);

        $d->forceFill(['statut' => 'nouvelle', 'prise_par_id' => null])->save();
        $this->actingAs($client)->delete(route('mes-demandes.destroy', $d))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($chemin);
    }

    public function test_le_personnel_n_utilise_pas_le_formulaire_client(): void
    {
        $e = $this->employe();

        $this->actingAs($e)->get(route('mes-demandes'))->assertRedirect();
        $this->actingAs($e)->post(route('mes-demandes.store'), ['type' => 'disponibilite', 'message' => 'x'])->assertForbidden();
        $this->assertSame(0, Demande::count());
    }

    public function test_il_faut_etre_connecte(): void
    {
        $this->get(route('mes-demandes'))->assertRedirect(route('login'));
        $this->post(route('mes-demandes.store'), [])->assertRedirect(route('login'));
    }

    /* ---------- Côté personnel ---------- */

    public function test_acces_a_la_file_selon_le_droit(): void
    {
        $this->actingAs($this->client())->get(route('file-pro'))->assertForbidden();
        $this->actingAs($this->employe([]))->get(route('file-pro'))->assertForbidden();
        $this->actingAs($this->employe(['demandes.repondre']))->get(route('file-pro'))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('file-pro'))->assertOk();
    }

    public function test_l_alerte_ne_montre_ni_nom_ni_message(): void
    {
        $client = $this->client();
        $this->demande($client, ['message' => 'DONNEE-SANTE-SECRETE']);

        $reponse = $this->actingAs($this->employe())->getJson(route('demandes.alertes'))->assertOk();
        $reponse->assertJsonPath('total', 1)->assertJsonPath('demandes.0.type', 'Ordonnance');

        $texte = $reponse->getContent();
        $this->assertStringNotContainsString('DONNEE-SANTE-SECRETE', $texte);
        $this->assertStringNotContainsString('Cliente Test', $texte);
    }

    public function test_l_alerte_renvoie_les_cinq_demandes_nouvelles_les_plus_recentes(): void
    {
        $client = $this->client();
        $date = now()->startOfSecond();
        $demandes = [];

        foreach (range(1, 7) as $minute) {
            $demandes[] = $this->demande($client, ['created_at' => $date->copy()->addMinutes($minute)]);
        }

        $idsAttendus = array_map(
            static fn (Demande $demande): int => $demande->id,
            array_slice(array_reverse($demandes), 0, 5),
        );

        $reponse = $this->actingAs($this->employe())->getJson(route('demandes.alertes'))->assertOk();

        $reponse->assertJsonPath('total', 7)->assertJsonCount(5, 'demandes');
        $this->assertSame($idsAttendus, array_column($reponse->json('demandes'), 'id'));
    }

    public function test_l_alerte_est_refusee_sans_le_droit(): void
    {
        $this->demande($this->client());

        $this->actingAs($this->employe([]))->getJson(route('demandes.alertes'))->assertForbidden();
        $this->actingAs($this->client())->getJson(route('demandes.alertes'))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->getJson(route('demandes.alertes'))->assertUnauthorized();
    }

    public function test_les_demandes_deja_prises_ne_declenchent_plus_d_alerte(): void
    {
        $this->demande($this->client(), ['statut' => 'en_cours']);

        $this->actingAs($this->employe())->getJson(route('demandes.alertes'))->assertJsonPath('total', 0);
    }

    public function test_une_demande_transferee_declenche_l_alerte_du_nouveau_responsable_seul(): void
    {
        $ancien = $this->employe();
        $nouveau = $this->employe();
        $tiers = $this->employe();
        $demande = $this->demande($this->client(), [
            'statut' => 'en_cours',
            'prise_par_id' => $nouveau->id,
        ]);

        $this->actingAs($nouveau)->getJson(route('demandes.alertes'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('demandes.0.id', $demande->id);

        $this->actingAs($ancien)->getJson(route('demandes.alertes'))
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->actingAs($tiers)->getJson(route('demandes.alertes'))
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_une_seule_personne_peut_prendre_la_demande(): void
    {
        $d = $this->demande($this->client());
        $a = $this->employe();
        $b = $this->employe();

        $this->actingAs($a)->post(route('demandes.prendre', $d))->assertRedirect(route('demandes.show', $d));
        $this->actingAs($b)->post(route('demandes.prendre', $d))->assertSessionHasErrors('demande');

        $d->refresh();
        $this->assertSame('en_cours', $d->statut);
        $this->assertSame($a->id, $d->prise_par_id);
    }

    public function test_la_prise_en_charge_est_atomique_au_niveau_du_modele(): void
    {
        $d = $this->demande($this->client());
        $a = $this->employe();
        $b = $this->employe();

        $this->assertTrue($d->prendrePar($a));
        $this->assertFalse($d->prendrePar($b)); // même objet « ancien » : la base refuse quand même
        $this->assertSame($a->id, $d->fresh()->prise_par_id);
    }

    public function test_seule_la_personne_qui_a_pris_la_demande_voit_l_ordonnance(): void
    {
        $d = $this->avecFichier($this->client());
        $a = $this->employe();
        $b = $this->employe();

        $this->actingAs($a)->get(route('demandes.ordonnance', $d))->assertForbidden(); // pas encore prise
        $this->actingAs($a)->post(route('demandes.prendre', $d));

        $this->actingAs($b)->get(route('demandes.ordonnance', $d))->assertForbidden();
        $this->actingAs($this->client())->get(route('demandes.ordonnance', $d))->assertForbidden();
        $this->actingAs($a)->get(route('demandes.ordonnance', $d))->assertOk();
    }

    public function test_repondre_supprime_l_ordonnance_et_garde_la_reponse(): void
    {
        $client = $this->client();
        $d = $this->avecFichier($client);
        $chemin = $d->ordonnance_chemin;
        $a = $this->employe();

        $this->actingAs($a)->post(route('demandes.prendre', $d));
        $this->actingAs($a)->post(route('demandes.repondre', $d), ['reponse' => 'Prête, passez la chercher.'])->assertSessionHasNoErrors();

        $d->refresh();
        $this->assertSame('traitee', $d->statut);
        $this->assertSame('Prête, passez la chercher.', $d->reponse);
        $this->assertNull($d->ordonnance_chemin);
        $this->assertNotNull($d->ordonnance_supprimee_le);
        Storage::disk('local')->assertMissing($chemin);

        $this->actingAs($client)->get(route('mes-demandes'))->assertSee('Prête, passez la chercher.');
        $this->assertDatabaseHas('journal_actions', ['action' => 'demande.traitee', 'cible_id' => $d->id]);
    }

    public function test_supprimer_ordonnance_renvoie_vrai_si_le_fichier_est_supprime(): void
    {
        $demande = $this->avecFichier($this->client());
        $chemin = $demande->ordonnance_chemin;

        $this->assertTrue($demande->supprimerOrdonnance());

        $this->assertNull($demande->fresh()->ordonnance_chemin);
        $this->assertNotNull($demande->fresh()->ordonnance_supprimee_le);
        Storage::disk('local')->assertMissing($chemin);
    }

    public function test_la_reponse_est_enregistree_si_la_suppression_de_l_ordonnance_echoue(): void
    {
        $demande = $this->avecFichier($this->client());
        $employe = $this->employe();
        $chemin = $demande->ordonnance_chemin;
        $this->actingAs($employe)->post(route('demandes.prendre', $demande));
        $disque = \Mockery::mock(Filesystem::class);
        $disque->shouldReceive('exists')->once()->with($chemin)->andReturn(true);
        $disque->shouldReceive('delete')->once()->with($chemin)->andReturn(false);
        Storage::shouldReceive('disk')->once()->with('local')->andReturn($disque);
        Log::shouldReceive('warning')->once()->with(
            'Suppression d\'ordonnance impossible',
            ['demande' => $demande->id],
        );

        $this->actingAs($employe)
            ->post(route('demandes.repondre', $demande), ['reponse' => 'Disponible demain.'])
            ->assertSessionHas(
                'status',
                'Réponse envoyée, mais l\'ordonnance n\'a pas pu être supprimée : prévenez l\'administratrice.',
            );

        $demande->refresh();
        $this->assertSame('traitee', $demande->statut);
        $this->assertSame('Disponible demain.', $demande->reponse);
        $this->assertSame($chemin, $demande->ordonnance_chemin);
        $this->assertNull($demande->ordonnance_supprimee_le);
    }

    public function test_supprimer_ordonnance_reussit_si_le_fichier_est_deja_absent(): void
    {
        $demande = $this->demande($this->client(), [
            'ordonnance_chemin' => 'ordonnances/deja-absente.pdf',
            'ordonnance_mime' => 'application/pdf',
        ]);

        $this->assertTrue($demande->supprimerOrdonnance());

        $this->assertNull($demande->fresh()->ordonnance_chemin);
        $this->assertNotNull($demande->fresh()->ordonnance_supprimee_le);
    }

    public function test_on_ne_repond_pas_a_la_demande_d_un_collegue(): void
    {
        $d = $this->avecFichier($this->client());
        $a = $this->employe();
        $b = $this->employe();

        $this->actingAs($a)->post(route('demandes.prendre', $d));
        $this->actingAs($b)->post(route('demandes.repondre', $d), ['reponse' => 'Intrus'])->assertSessionHasErrors('demande');

        $this->assertSame('en_cours', $d->fresh()->statut);
        Storage::disk('local')->assertExists($d->ordonnance_chemin);
    }

    public function test_la_reponse_est_obligatoire(): void
    {
        $d = $this->demande($this->client());
        $a = $this->employe();
        $this->actingAs($a)->post(route('demandes.prendre', $d));

        $this->actingAs($a)->post(route('demandes.repondre', $d), ['reponse' => ''])->assertSessionHasErrors('reponse');
        $this->assertSame('en_cours', $d->fresh()->statut);
    }

    public function test_liberer_remet_la_demande_dans_la_file(): void
    {
        $d = $this->demande($this->client());
        $a = $this->employe();
        $b = $this->employe();
        $admin = User::factory()->admin()->create();

        $this->actingAs($a)->post(route('demandes.prendre', $d));
        $this->actingAs($b)->post(route('demandes.liberer', $d))->assertSessionHasErrors('demande');
        $this->actingAs($a)->post(route('demandes.liberer', $d))->assertSessionHasNoErrors();
        $this->assertSame('nouvelle', $d->fresh()->statut);

        $this->actingAs($a)->post(route('demandes.prendre', $d));
        $this->actingAs($admin)->post(route('demandes.liberer', $d))->assertSessionHasNoErrors(); // l'administratrice peut débloquer
        $this->assertNull($d->fresh()->prise_par_id);
    }

    public function test_le_journal_ne_contient_jamais_le_contenu(): void
    {
        $d = $this->demande($this->client(), ['message' => 'DONNEE-SANTE-SECRETE']);
        $a = $this->employe();
        $this->actingAs($a)->post(route('demandes.prendre', $d));
        $this->actingAs($a)->post(route('demandes.repondre', $d), ['reponse' => 'REPONSE-SECRETE']);

        $journal = json_encode(JournalAction::all()->toArray());
        $this->assertStringNotContainsString('DONNEE-SANTE-SECRETE', $journal);
        $this->assertStringNotContainsString('REPONSE-SECRETE', $journal);
    }

    public function test_un_employe_sans_le_droit_ne_peut_rien_faire_sur_une_demande(): void
    {
        $d = $this->avecFichier($this->client());
        $e = $this->employe([]);

        $this->actingAs($e)->get(route('demandes.show', $d))->assertForbidden();
        $this->actingAs($e)->post(route('demandes.prendre', $d))->assertForbidden();
        $this->actingAs($e)->get(route('demandes.ordonnance', $d))->assertForbidden();
        $this->assertSame('nouvelle', $d->fresh()->statut);
    }

    /* ---------- Suppressions et purge ---------- */

    public function test_supprimer_son_compte_supprime_demandes_et_ordonnances(): void
    {
        $client = $this->client();
        $d = $this->avecFichier($client);
        $chemin = $d->ordonnance_chemin;

        $client->fermerLeCompte();

        $this->assertSame(0, Demande::count());
        Storage::disk('local')->assertMissing($chemin);
    }

    public function test_la_purge_supprime_les_vieilles_ordonnances_non_traitees(): void
    {
        $client = $this->client();
        $vieille = $this->avecFichier($client, 'ordonnances/vieille.pdf');
        $vieille->forceFill(['created_at' => now()->subDays(10)])->save();
        $recente = $this->avecFichier($client, 'ordonnances/recente.pdf');

        Artisan::call('demandes:purger');

        Storage::disk('local')->assertMissing('ordonnances/vieille.pdf');
        Storage::disk('local')->assertExists('ordonnances/recente.pdf');
        $this->assertNull($vieille->fresh()->ordonnance_chemin);
        $this->assertNotNull($vieille->fresh()->ordonnance_supprimee_le);
        $this->assertNotNull($recente->fresh()->ordonnance_chemin);
    }

    public function test_la_purge_ne_compte_que_les_ordonnances_supprimees(): void
    {
        $client = $this->client();
        $supprimee = $this->demande($client, [
            'ordonnance_chemin' => 'ordonnances/supprimee.pdf',
            'created_at' => now()->subDays(10),
        ]);
        $echec = $this->demande($client, [
            'ordonnance_chemin' => 'ordonnances/echec.pdf',
            'created_at' => now()->subDays(10),
        ]);
        $disque = \Mockery::mock(Filesystem::class);
        $disque->shouldReceive('exists')->once()->with('ordonnances/supprimee.pdf')->andReturn(true);
        $disque->shouldReceive('delete')->once()->with('ordonnances/supprimee.pdf')->andReturn(true);
        $disque->shouldReceive('exists')->once()->with('ordonnances/echec.pdf')->andReturn(true);
        $disque->shouldReceive('delete')->once()->with('ordonnances/echec.pdf')->andReturn(false);
        Storage::shouldReceive('disk')->twice()->with('local')->andReturn($disque);
        Log::shouldReceive('warning')->once()->with(
            'Suppression d\'ordonnance impossible',
            ['demande' => $echec->id],
        );

        Artisan::call('demandes:purger');

        $this->assertStringContainsString('Ordonnances supprimées : 1', Artisan::output());
        $this->assertNull($supprimee->fresh()->ordonnance_chemin);
        $this->assertSame('ordonnances/echec.pdf', $echec->fresh()->ordonnance_chemin);
    }

    public function test_la_purge_supprime_les_anciennes_demandes_traitees(): void
    {
        $client = $this->client();
        $ancienne = $this->demande($client, ['statut' => 'traitee', 'traitee_le' => now()->subMonths(13)]);
        $recente = $this->demande($client, ['statut' => 'traitee', 'traitee_le' => now()->subMonth()]);

        Artisan::call('demandes:purger');

        $this->assertNull($ancienne->fresh());
        $this->assertNotNull($recente->fresh());
    }

    /* ---------- Intégration des vues ---------- */

    public function test_l_alerte_est_inseree_dans_les_pages_du_personnel(): void
    {
        // Échoue tant que la ligne @include('partials.alerte-demandes') n'est pas ajoutée dans layouts/app.blade.php
        $this->actingAs($this->employe())->get(route('file-pro'))->assertOk()->assertSee('data-alerte-demandes', false);
    }

    public function test_l_alerte_est_inseree_dans_le_layout_administrateur(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin'))
            ->assertOk()
            ->assertSee('data-alerte-demandes', false);
    }

    public function test_l_alerte_n_apparait_pas_pour_un_client(): void
    {
        $this->actingAs($this->client())->get(route('mes-demandes'))->assertOk()->assertDontSee('data-alerte-demandes', false);
    }

    public function test_l_employe_sans_le_droit_arrive_ailleurs_qu_a_la_file(): void
    {
        $e = $this->employe(['journal.voir']);
        $this->assertSame('journal-actions', $e->accueil());
        $this->assertSame('home', $this->employe([])->accueil());
        $this->assertSame('file-pro', $this->employe()->accueil());
    }

    public function test_les_cases_choisies_a_la_creation_l_emportent(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('comptes.store'), [
            'name' => 'Nouveau', 'email' => 'nouveau@example.com', 'role' => 'employe',
            'permissions_form' => '1', 'permissions' => ['journal.voir'], 'password' => 'unmotdepassesolide1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['journal.voir'], User::where('email', 'nouveau@example.com')->first()->permissions);

        $this->actingAs($admin)->post(route('comptes.store'), [
            'name' => 'Sans case', 'email' => 'sans@example.com', 'role' => 'employe',
            'permissions_form' => '1', 'password' => 'unmotdepassesolide1',
        ])->assertSessionHasNoErrors();
        $this->assertSame([], User::where('email', 'sans@example.com')->first()->permissions);
    }

    public function test_la_desactivation_renouvelle_le_jeton_se_souvenir_de_moi(): void
    {
        $admin = User::factory()->admin()->create();
        $e = $this->employe();
        $e->forceFill(['remember_token' => 'ancien-jeton'])->save();

        $this->actingAs($admin)->put(route('comptes.desactiver', $e))->assertSessionHasNoErrors();

        $this->assertNotSame('ancien-jeton', $e->fresh()->remember_token);
    }

    public function test_le_poste_auxiliaire_existe_au_depart(): void
    {
        $this->seed(PosteSeeder::class);
        $this->assertDatabaseHas('postes', ['nom' => 'Auxiliaire']);
    }
}
