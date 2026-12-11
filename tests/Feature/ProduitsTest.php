<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\Produit;
use App\Models\User;
use Database\Seeders\ProduitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProduitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_catalogue_affiche_uniquement_les_produits_visibles_de_sa_categorie_dans_l_ordre_demande(): void
    {
        Produit::factory()->create(['nom' => 'Zed produit', 'position' => 1]);
        Produit::factory()->create(['nom' => 'Alpha produit', 'position' => 1]);
        Produit::factory()->create(['nom' => 'Produit plus tard', 'position' => 2]);
        Produit::factory()->create(['nom' => 'Produit masqué', 'visible' => false]);
        Produit::factory()->create(['nom' => 'Miel privé', 'categorie' => 'miel']);

        $this->get(route('catalogue'))
            ->assertOk()
            ->assertSeeInOrder(['Alpha produit', 'Zed produit', 'Produit plus tard'])
            ->assertDontSee('Produit masqué')
            ->assertDontSee('Miel privé')
            ->assertSee('Prix en pharmacie')
            ->assertDontSee('panier')
            ->assertDontSee('acheter')
            ->assertDontSee('<form', false);
    }

    public function test_la_page_miel_affiche_ses_produits_et_le_prix_formatte_sans_fonction_de_vente(): void
    {
        Produit::factory()->create([
            'categorie' => 'miel',
            'nom' => 'Miel, 1 litre',
            'format' => '1 litre',
            'prix_fcfa' => 3500,
        ]);
        Produit::factory()->create([
            'categorie' => 'miel',
            'nom' => 'Miel, format test',
            'prix_fcfa' => 1500,
        ]);
        Produit::factory()->create(['categorie' => 'catalogue', 'nom' => 'Produit catalogue privé']);
        Produit::factory()->create(['categorie' => 'miel', 'nom' => 'Miel masqué', 'visible' => false]);

        $this->get(route('miel'))
            ->assertOk()
            ->assertSee('Miel, 1 litre')
            ->assertSee('3 500 FCFA')
            ->assertSee('1 500 FCFA')
            ->assertSee('prix indicatif, à confirmer en pharmacie')
            ->assertSee('La commande en ligne n’est pas disponible')
            ->assertDontSee('Produit catalogue privé')
            ->assertDontSee('Miel masqué')
            ->assertDontSee('panier')
            ->assertDontSee('acheter')
            ->assertDontSee('<form', false);
    }

    public function test_un_employe_sans_permission_ne_peut_pas_gerer_le_catalogue(): void
    {
        $employe = User::factory()->employe()->create();
        $employe->forceFill(['permissions' => ['publications.gerer']])->save();

        $this->actingAs($employe)->get(route('admin-catalogue'))->assertForbidden();
        $this->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Produit interdit',
        ])->assertForbidden();

        $autorise = User::factory()->employe()->create();
        $autorise->forceFill(['permissions' => ['catalogue.gerer']])->save();
        $this->actingAs($autorise)->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Produit autorisé',
        ])->assertRedirect(route('admin-catalogue'));
        $this->assertDatabaseHas('produits', ['nom' => 'Produit autorisé', 'categorie' => 'catalogue']);
    }

    public function test_la_validation_refuse_une_categorie_invalide_un_prix_negatif_et_un_nom_vide(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('produits.store'), [
            'categorie' => 'autre',
            'nom' => '',
            'prix_fcfa' => -1,
        ])->assertSessionHasErrors(['categorie', 'nom', 'prix_fcfa']);

        $this->assertDatabaseCount('produits', 0);
    }

    public function test_la_categorie_d_un_produit_ne_peut_pas_etre_modifiee(): void
    {
        $admin = User::factory()->admin()->create();
        $produit = Produit::factory()->create(['categorie' => 'catalogue', 'nom' => 'Produit initial']);

        $this->actingAs($admin)->put(route('produits.update', $produit), [
            'categorie' => 'miel',
            'nom' => 'Produit modifié',
            'description' => '',
            'format' => '',
            'prix_fcfa' => '',
            'position' => 0,
        ])->assertSessionHasErrors('categorie');

        $this->assertSame('catalogue', $produit->fresh()->categorie);
        $this->assertSame('Produit initial', $produit->fresh()->nom);
    }

    public function test_un_administrateur_peut_creer_modifier_masquer_et_supprimer_un_produit_avec_journal_minimal(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('produits.store'), [
            'categorie' => 'miel',
            'nom' => 'Miel test',
            'description' => 'Description non journalisée',
            'format' => 'Pot de 500 g',
            'prix_fcfa' => 1500,
            'position' => 2,
            'visible' => '1',
        ])->assertRedirect(route('admin-catalogue'));

        $produit = Produit::query()->where('nom', 'Miel test')->firstOrFail();
        $this->get(route('admin-catalogue'))
            ->assertOk()
            ->assertSee($produit->nom);
        $this->assertSame('miel', $produit->categorie);
        $this->assertDatabaseHas('journal_actions', ['action' => 'produit.cree', 'cible_id' => $produit->id]);

        $actionCreation = JournalAction::query()->where('action', 'produit.cree')->firstOrFail();
        $this->assertSame(['id' => $produit->id, 'nom' => 'Miel test'], $actionCreation->details);
        $this->assertStringNotContainsString('Description non journalisée', json_encode($actionCreation->details));

        $this->put(route('produits.update', $produit), [
            'nom' => 'Miel modifié',
            'description' => 'Nouvelle description',
            'format' => 'Pot de 750 g',
            'prix_fcfa' => 2200,
            'position' => 1,
            'visible' => '1',
        ])->assertRedirect(route('admin-catalogue'));

        $this->assertSame('Miel modifié', $produit->fresh()->nom);
        $this->assertSame('miel', $produit->fresh()->categorie);

        $this->put(route('produits.visibilite', $produit))->assertRedirect(route('admin-catalogue'));
        $this->assertFalse($produit->fresh()->visible);

        $this->delete(route('produits.destroy', $produit))->assertRedirect(route('admin-catalogue'));
        $this->assertDatabaseMissing('produits', ['id' => $produit->id]);
        $this->assertDatabaseHas('journal_actions', ['action' => 'produit.supprime', 'cible_id' => $produit->id]);
    }

    public function test_le_seeder_des_produits_est_idempotent_et_ne_remplace_pas_une_modification(): void
    {
        $seeder = app(ProduitSeeder::class);
        $seeder->run();
        $produit = Produit::query()->where('categorie', 'miel')->where('nom', 'Miel, 1 litre')->firstOrFail();
        $produit->update(['prix_fcfa' => 4000]);

        $seeder->run();

        $this->assertSame(16, Produit::query()->count());
        $this->assertSame(4000, $produit->fresh()->prix_fcfa);
    }
}
