<?php

namespace Tests\Feature;

use App\Models\CommandeMiel;
use App\Models\ComptesArchive;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandeMielTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_client_commande_le_format_choisi_avec_le_prix_serveur_et_un_historique_initial(): void
    {
        $client = User::factory()->create(['name' => 'Cliente commande']);
        $produit = $this->miel(['nom' => 'Miel de karité']);
        $produit->formats()->create(['format' => '250 g', 'prix_fcfa' => 1000]);
        $format = $produit->formats()->create(['format' => '500 g', 'prix_fcfa' => 2500]);

        $this->actingAs($client)->post(route('mes-commandes.store'), [
            'produit_id' => $produit->id,
            'produit_format_id' => $format->id,
            'quantite' => 2,
            'prix_unitaire_fcfa' => 1,
            'montant_total_fcfa' => 1,
            'produit_nom' => 'Nom soumis',
            'statut' => 'retiree',
        ])->assertRedirect(route('mes-commandes'))->assertSessionHasNoErrors();

        $commande = CommandeMiel::firstOrFail();
        $this->assertSame($client->id, $commande->user_id);
        $this->assertSame('Miel de karité', $commande->produit_nom);
        $this->assertSame('500 g', $commande->format_nom);
        $this->assertSame(2500, $commande->prix_unitaire_fcfa);
        $this->assertSame(5000, $commande->montant_total_fcfa);
        $this->assertSame('en_attente', $commande->statut);
        $this->assertDatabaseHas('commande_miel_historiques', [
            'commande_miel_id' => $commande->id,
            'ancien_statut' => null,
            'nouveau_statut' => 'en_attente',
            'acteur_user_id' => $client->id,
        ]);
        $this->assertDatabaseHas('journal_actions', [
            'action' => 'commande_miel.creee',
            'cible_id' => $commande->id,
        ]);

        $produit->forceFill(['nom' => 'Miel renommé'])->save();
        $format->forceFill(['prix_fcfa' => 9000])->save();
        $this->assertSame('Miel de karité', $commande->fresh()->produit_nom);
        $this->assertSame(2500, $commande->fresh()->prix_unitaire_fcfa);
        $this->assertSame(5000, $commande->fresh()->montant_total_fcfa);
    }

    public function test_un_prix_non_communique_est_enregistre_comme_montant_null(): void
    {
        $client = User::factory()->create();
        $produit = $this->miel(['nom' => 'Miel sans prix']);
        $format = $produit->formats()->create(['format' => 'Pot de 300 g', 'prix_fcfa' => null]);

        $this->actingAs($client)->post(route('mes-commandes.store'), [
            'produit_id' => $produit->id,
            'produit_format_id' => $format->id,
            'quantite' => 3,
        ])->assertRedirect(route('mes-commandes'));

        $this->assertDatabaseHas('commandes_miel', [
            'produit_nom' => 'Miel sans prix',
            'prix_unitaire_fcfa' => null,
            'montant_total_fcfa' => null,
        ]);

        $this->actingAs($client)->get(route('mes-commandes'))
            ->assertOk()
            ->assertSee('prix non communiqué')
            ->assertSee('à confirmer en pharmacie');
    }

    public function test_un_prix_zero_reste_distinct_d_un_prix_non_communique(): void
    {
        $client = User::factory()->create();
        $produit = $this->miel(['nom' => 'Miel tarif zéro']);
        $format = $produit->formats()->create(['format' => 'Pot test', 'prix_fcfa' => 0]);

        $this->actingAs($client)->post(route('mes-commandes.store'), [
            'produit_id' => $produit->id,
            'produit_format_id' => $format->id,
            'quantite' => 2,
        ])->assertRedirect(route('mes-commandes'));

        $this->assertDatabaseHas('commandes_miel', [
            'produit_nom' => 'Miel tarif zéro',
            'prix_unitaire_fcfa' => 0,
            'montant_total_fcfa' => 0,
        ]);
    }

    public function test_un_miel_legacy_sans_ligne_de_format_utilise_son_format_et_son_prix_enregistres(): void
    {
        $client = User::factory()->create();
        $produit = $this->miel([
            'nom' => 'Miel legacy',
            'format' => 'Pot de 1 kg',
            'prix_fcfa' => 4000,
        ]);

        $this->actingAs($client)->post(route('mes-commandes.store'), [
            'produit_id' => $produit->id,
            'quantite' => 1,
        ])->assertRedirect(route('mes-commandes'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('commandes_miel', [
            'produit_nom' => 'Miel legacy',
            'format_nom' => 'Pot de 1 kg',
            'prix_unitaire_fcfa' => 4000,
            'montant_total_fcfa' => 4000,
        ]);
    }

    public function test_une_commande_refuse_un_produit_cache_ou_un_format_d_un_autre_miel(): void
    {
        $client = User::factory()->create();
        $visible = $this->miel(['nom' => 'Miel visible']);
        $autre = $this->miel(['nom' => 'Autre miel']);
        $formatAutre = $autre->formats()->create(['format' => 'Autre format', 'prix_fcfa' => 1200]);
        $cache = $this->miel(['nom' => 'Miel masqué', 'visible' => false]);
        $medicament = Produit::factory()->create(['nom' => 'Produit catalogue']);

        $this->actingAs($client)->post(route('mes-commandes.store'), [
            'produit_id' => $visible->id,
            'produit_format_id' => $formatAutre->id,
            'quantite' => 1,
        ])->assertSessionHasErrors('produit_format_id');

        $this->actingAs($client)->post(route('mes-commandes.store'), [
            'produit_id' => $cache->id,
            'quantite' => 1,
        ])->assertSessionHasErrors('produit_id');
        $this->actingAs($client)->post(route('mes-commandes.store'), [
            'produit_id' => $medicament->id,
            'quantite' => 1,
        ])->assertSessionHasErrors('produit_id');

        $this->assertDatabaseCount('commandes_miel', 0);
    }

    public function test_la_suppression_du_produit_preserve_la_commande_et_ses_snapshots(): void
    {
        $client = User::factory()->create();
        $produit = $this->miel(['nom' => 'Miel conservé']);
        $format = $produit->formats()->create(['format' => 'Pot de 500 g', 'prix_fcfa' => 3200]);
        $commande = $this->commande($client, $produit, 'Pot de 500 g', 3200);
        $commande->forceFill(['produit_format_id' => $format->id])->save();

        $produit->delete();

        $commande->refresh();
        $this->assertNull($commande->produit_id);
        $this->assertNull($commande->produit_format_id);
        $this->assertSame('Miel conservé', $commande->produit_nom);
        $this->assertSame('Pot de 500 g', $commande->format_nom);
        $this->assertSame(3200, $commande->prix_unitaire_fcfa);
    }

    public function test_la_quantite_superieure_a_la_limite_est_refusee(): void
    {
        $client = User::factory()->create();
        $produit = $this->miel();

        $this->actingAs($client)->post(route('mes-commandes.store'), [
            'produit_id' => $produit->id,
            'quantite' => 100,
        ])->assertSessionHasErrors('quantite');

        $this->assertDatabaseCount('commandes_miel', 0);
    }

    public function test_seul_un_client_connecte_peut_commander_et_consulter_ses_commandes(): void
    {
        $this->get(route('mes-commandes'))->assertRedirect(route('login'));
        $this->post(route('mes-commandes.store'), [])->assertRedirect(route('login'));

        $employe = $this->employe([]);
        $this->actingAs($employe)->get(route('mes-commandes'))->assertForbidden();
        $this->actingAs($employe)->post(route('mes-commandes.store'), [])->assertForbidden();
        $this->assertDatabaseCount('commandes_miel', 0);
    }

    public function test_le_client_ne_voit_que_ses_commandes_et_le_miel_affiche_un_formulaire_de_commande(): void
    {
        $client = User::factory()->create();
        $autre = User::factory()->create();
        $produit = $this->miel(['nom' => 'Miel formulaire']);
        $format = $produit->formats()->create(['format' => '250 g', 'prix_fcfa' => 1500]);
        $commande = $this->commande($client, $produit, $format->format, 1500);
        $commandeAutre = $this->commande($autre, $produit, $format->format, 1500);

        $this->actingAs($client)->get(route('mes-commandes'))
            ->assertOk()
            ->assertSee('Commande #'.$commande->id)
            ->assertDontSee('Commande #'.$commandeAutre->id);

        $this->get(route('miel'))
            ->assertOk()
            ->assertSee('Transmettre ma commande')
            ->assertSee('name="produit_format_id"', false)
            ->assertSee('Miel formulaire');
    }

    public function test_la_permission_catalogue_gerer_est_requise_pour_gerer_et_faire_avancer_une_commande(): void
    {
        $produit = $this->miel();
        $client = User::factory()->create();
        $commande = $this->commande($client, $produit, 'Pot', 2000);
        $sansPermission = $this->employe([]);
        $clientSansPermission = User::factory()->create();

        $this->actingAs($sansPermission)->get(route('admin-commandes-miel'))->assertForbidden();
        $this->actingAs($sansPermission)->put(route('commandes-miel.statut', $commande), ['statut' => 'en_traitement'])->assertForbidden();
        $this->actingAs($clientSansPermission)->get(route('admin-commandes-miel'))->assertForbidden();
        $this->assertSame('en_attente', $commande->fresh()->statut);

        $gestionnaire = $this->employe(['catalogue.gerer']);
        $this->actingAs($gestionnaire)->get(route('admin-commandes-miel'))
            ->assertOk()
            ->assertSee($client->name)
            ->assertSee('Miel test');

        $this->actingAs($gestionnaire)->put(route('commandes-miel.statut', $commande), [
            'statut' => 'en_traitement',
        ])->assertRedirect(route('admin-commandes-miel'))->assertSessionHasNoErrors();

        $this->assertSame('en_traitement', $commande->fresh()->statut);
        $this->assertDatabaseHas('commande_miel_historiques', [
            'commande_miel_id' => $commande->id,
            'ancien_statut' => 'en_attente',
            'nouveau_statut' => 'en_traitement',
            'acteur_user_id' => $gestionnaire->id,
        ]);
        $this->assertDatabaseHas('journal_actions', [
            'action' => 'commande_miel.statut_modifie',
            'cible_id' => $commande->id,
        ]);
    }

    public function test_les_transitions_finales_ne_peuvent_pas_etre_reouvertes(): void
    {
        $produit = $this->miel();
        $client = User::factory()->create();
        $commande = $this->commande($client, $produit, 'Pot', 2000, 'retiree');
        $gestionnaire = $this->employe(['catalogue.gerer']);

        $this->actingAs($gestionnaire)->put(route('commandes-miel.statut', $commande), [
            'statut' => 'en_attente',
        ])->assertSessionHasErrors('statut');

        $this->assertSame('retiree', $commande->fresh()->statut);
        $this->assertDatabaseCount('commande_miel_historiques', 0);
    }

    public function test_le_cycle_valide_passe_du_traitement_au_retrait_et_conserve_chaque_etat(): void
    {
        $client = User::factory()->create();
        $produit = $this->miel();
        $commande = $this->commande($client, $produit, 'Pot', 2000);
        $gestionnaire = $this->employe(['catalogue.gerer']);

        foreach (['en_traitement', 'prete', 'retiree'] as $statut) {
            $this->actingAs($gestionnaire)->put(route('commandes-miel.statut', $commande), [
                'statut' => $statut,
            ])->assertRedirect(route('admin-commandes-miel'))->assertSessionHasNoErrors();
        }

        $this->assertSame('retiree', $commande->fresh()->statut);
        $this->assertDatabaseCount('commande_miel_historiques', 3);
        $this->assertDatabaseHas('commande_miel_historiques', [
            'commande_miel_id' => $commande->id,
            'ancien_statut' => 'en_traitement',
            'nouveau_statut' => 'prete',
        ]);
        $this->assertDatabaseHas('commande_miel_historiques', [
            'commande_miel_id' => $commande->id,
            'ancien_statut' => 'prete',
            'nouveau_statut' => 'retiree',
        ]);
    }

    public function test_une_commande_peut_etre_annulee_avant_le_retrait_mais_pas_reouverte(): void
    {
        $client = User::factory()->create();
        $produit = $this->miel();
        $commande = $this->commande($client, $produit, 'Pot', 2000);
        $gestionnaire = $this->employe(['catalogue.gerer']);

        $this->actingAs($gestionnaire)->put(route('commandes-miel.statut', $commande), [
            'statut' => 'annulee',
        ])->assertRedirect(route('admin-commandes-miel'))->assertSessionHasNoErrors();
        $this->actingAs($gestionnaire)->put(route('commandes-miel.statut', $commande), [
            'statut' => 'en_traitement',
        ])->assertSessionHasErrors('statut');

        $this->assertSame('annulee', $commande->fresh()->statut);
        $this->assertDatabaseCount('commande_miel_historiques', 1);
    }

    public function test_une_transition_qui_saute_une_etape_est_refusee(): void
    {
        $client = User::factory()->create();
        $produit = $this->miel();
        $commande = $this->commande($client, $produit, 'Pot', 2000);
        $gestionnaire = $this->employe(['catalogue.gerer']);

        $this->actingAs($gestionnaire)->put(route('commandes-miel.statut', $commande), [
            'statut' => 'prete',
        ])->assertSessionHasErrors('statut');

        $this->assertSame('en_attente', $commande->fresh()->statut);
        $this->assertDatabaseCount('commande_miel_historiques', 0);
    }

    public function test_les_commandes_et_leur_historique_restent_associes_a_l_archive_du_client(): void
    {
        $client = User::factory()->create(['name' => 'Client à archiver']);
        $produit = $this->miel();
        $commande = $this->commande($client, $produit, 'Pot', 2000);
        $commande->historiques()->create([
            'ancien_statut' => null,
            'nouveau_statut' => 'en_attente',
            'acteur_user_id' => $client->id,
        ]);
        $this->actingAs($client)->delete(route('profil.destroy'), [
            'mot_de_passe_suppression' => 'password',
        ])->assertRedirect(route('login'));

        $archive = ComptesArchive::where('user_id', $client->id)->firstOrFail();
        $commande->refresh();
        $this->assertNull($commande->user_id);
        $this->assertSame($archive->id, $commande->compte_archive_id);
        $this->assertDatabaseHas('commande_miel_historiques', [
            'commande_miel_id' => $commande->id,
            'acteur_user_id' => null,
            'acteur_archive_id' => $archive->id,
        ]);
    }

    public function test_l_alerte_commune_signale_les_commandes_sans_exposer_l_identite_du_client(): void
    {
        $client = User::factory()->create(['name' => 'IDENTITE-CLIENT-PRIVEE']);
        $produit = $this->miel();
        $commande = $this->commande($client, $produit, 'Pot', 2000);
        $gestionnaire = $this->employe(['catalogue.gerer']);

        $reponse = $this->actingAs($gestionnaire)->getJson(route('demandes.alertes'))->assertOk();
        $reponse->assertJsonPath('total', 0)
            ->assertJsonPath('total_commandes', 1)
            ->assertJsonPath('commandes.0.id', $commande->id);
        $this->assertStringNotContainsString('IDENTITE-CLIENT-PRIVEE', $reponse->getContent());

        $this->actingAs($this->employe([]))->getJson(route('demandes.alertes'))->assertForbidden();
    }

    private function miel(array $attributes = []): Produit
    {
        $produit = Produit::factory()->create(['nom' => $attributes['nom'] ?? 'Miel test']);
        $produit->forceFill(array_merge([
            'categorie' => 'miel',
            'visible' => true,
            'prix_fcfa' => null,
        ], $attributes))->save();

        return $produit;
    }

    private function commande(User $client, Produit $produit, string $format, ?int $prix, string $statut = 'en_attente'): CommandeMiel
    {
        return CommandeMiel::create([
            'user_id' => $client->id,
            'produit_id' => $produit->id,
            'produit_nom' => $produit->nom,
            'format_nom' => $format,
            'quantite' => 1,
            'prix_unitaire_fcfa' => $prix,
            'montant_total_fcfa' => $prix,
            'statut' => $statut,
        ]);
    }

    private function employe(array $permissions): User
    {
        $employe = User::factory()->employe()->create();
        $employe->forceFill(['permissions' => $permissions])->save();

        return $employe;
    }
}
