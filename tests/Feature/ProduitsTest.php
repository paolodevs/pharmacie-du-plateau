<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\Produit;
use App\Models\User;
use Database\Seeders\ProduitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            ->assertSee('Aucun média associé à ce produit.')
            ->assertDontSee('assets/images/catalogue/cosmetiques-vitrine.jpg')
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
        Produit::factory()->create([
            'categorie' => 'miel',
            'nom' => 'Miel, prix absent',
        ]);
        Produit::factory()->create(['categorie' => 'catalogue', 'nom' => 'Produit catalogue privé']);
        Produit::factory()->create(['categorie' => 'miel', 'nom' => 'Miel masqué', 'visible' => false]);

        $this->get(route('miel'))
            ->assertOk()
            ->assertSee('Miel, 1 litre')
            ->assertSee('3 500 FCFA')
            ->assertSee('1 500 FCFA')
            ->assertSee('Prix non communiqué')
            ->assertSee('prix indicatif, à confirmer en pharmacie')
            ->assertSee('La commande en ligne concerne uniquement le miel')
            ->assertSee('Aucun média associé à ce produit.')
            ->assertDontSee('cire-miel-deux-formats.jpg')
            ->assertDontSee('Produit catalogue privé')
            ->assertDontSee('Miel masqué')
            ->assertDontSee('panier')
            ->assertDontSee('acheter')
            ->assertDontSee('<form', false);
    }

    public function test_un_employe_sans_permission_ne_peut_pas_gerer_le_catalogue(): void
    {
        Storage::fake('public');
        $employe = User::factory()->employe()->create();
        $employe->forceFill(['permissions' => ['publications.gerer']])->save();

        $this->actingAs($employe)->get(route('admin-catalogue'))->assertForbidden();
        $this->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Produit interdit',
        ])->assertForbidden();
        $this->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Fichier interdit',
            'media_image' => UploadedFile::fake()->image('interdit.png'),
        ])->assertForbidden();

        $autorise = User::factory()->employe()->create();
        $autorise->forceFill(['permissions' => ['catalogue.gerer']])->save();
        $this->actingAs($autorise)->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Produit autorisé',
        ])->assertRedirect(route('admin-catalogue'));
        $this->assertDatabaseHas('produits', ['nom' => 'Produit autorisé', 'categorie' => 'catalogue']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_un_produit_peut_etre_cree_avec_une_image_ou_une_video_reellement_stockee(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Produit avec image',
            'media_image' => UploadedFile::fake()->image('produit.jpg'),
        ])->assertRedirect(route('admin-catalogue'));

        $produitImage = Produit::query()->where('nom', 'Produit avec image')->firstOrFail();
        $this->assertSame('image', $produitImage->media_type);
        $this->assertStringStartsWith('produits/', $produitImage->media_path);
        $this->assertStringNotContainsString('produit.jpg', $produitImage->media_path);
        Storage::disk('public')->assertExists($produitImage->media_path);

        $this->actingAs($admin)->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Produit avec vidéo',
            'media_video' => UploadedFile::fake()->create('presentation.mp4', 100, 'video/mp4'),
        ])->assertRedirect(route('admin-catalogue'));

        $produitVideo = Produit::query()->where('nom', 'Produit avec vidéo')->firstOrFail();
        $this->assertSame('video', $produitVideo->media_type);
        $this->assertStringStartsWith('produits/', $produitVideo->media_path);
        Storage::disk('public')->assertExists($produitVideo->media_path);

        $this->get(route('catalogue'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($produitImage->media_path), false)
            ->assertSee(Storage::disk('public')->url($produitVideo->media_path), false);
    }

    public function test_la_modification_conserve_remplace_et_supprime_le_media_explicitement(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Produit média',
            'media_image' => UploadedFile::fake()->image('premiere.png'),
        ])->assertRedirect(route('admin-catalogue'));

        $produit = Produit::query()->where('nom', 'Produit média')->firstOrFail();
        $premierChemin = $produit->media_path;

        $this->actingAs($admin)->put(route('produits.update', $produit), [
            'nom' => 'Produit renommé',
            'description' => 'Fiche modifiée sans choisir de fichier.',
        ])->assertRedirect(route('admin-catalogue'));

        $this->assertSame($premierChemin, $produit->fresh()->media_path);
        Storage::disk('public')->assertExists($premierChemin);

        $this->put(route('produits.update', $produit), [
            'nom' => 'Produit renommé',
            'description' => 'Remplacement par vidéo.',
            'media_video' => UploadedFile::fake()->create('remplacement.mp4', 100, 'video/mp4'),
        ])->assertRedirect(route('admin-catalogue'));

        $nouveauChemin = $produit->fresh()->media_path;
        $this->assertNotSame($premierChemin, $nouveauChemin);
        $this->assertSame('video', $produit->fresh()->media_type);
        Storage::disk('public')->assertMissing($premierChemin);
        Storage::disk('public')->assertExists($nouveauChemin);

        $this->put(route('produits.update', $produit), [
            'nom' => 'Produit renommé',
            'description' => 'Média retiré explicitement.',
            'supprimer_media' => '1',
        ])->assertRedirect(route('admin-catalogue'));

        $this->assertNull($produit->fresh()->media_path);
        $this->assertNull($produit->fresh()->media_type);
        Storage::disk('public')->assertMissing($nouveauChemin);
    }

    public function test_les_types_de_media_non_autorises_et_deux_medias_simultanes_sont_refuses(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Fichier interdit',
            'media_image' => UploadedFile::fake()->create('programme.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('media_image');

        $this->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Deux fichiers',
            'media_image' => UploadedFile::fake()->image('photo.png'),
            'media_video' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
        ])->assertSessionHasErrors('media_image');

        $this->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Image trop volumineuse',
            'media_image' => UploadedFile::fake()->image('grosse.png')->size(10241),
        ])->assertSessionHasErrors('media_image');

        $this->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Vidéo trop volumineuse',
            'media_video' => UploadedFile::fake()->create('grosse.mp4', 102401, 'video/mp4'),
        ])->assertSessionHasErrors('media_video');

        $this->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Format vidéo interdit',
            'media_video' => UploadedFile::fake()->create('clip.mov', 100, 'video/quicktime'),
        ])->assertSessionHasErrors('media_video');

        $this->assertDatabaseCount('produits', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_un_format_d_un_autre_miel_ne_peut_pas_etre_modifie(): void
    {
        $admin = User::factory()->admin()->create();
        $mielCible = Produit::factory()->create(['categorie' => 'miel', 'nom' => 'Miel cible']);
        $mielAutre = Produit::factory()->create(['categorie' => 'miel', 'nom' => 'Autre miel']);
        $formatAutre = $mielAutre->formats()->create(['format' => 'Pot protégé', 'prix_fcfa' => 900]);

        $this->actingAs($admin)->put(route('produits.update', $mielCible), [
            'nom' => 'Miel cible modifié',
            'formats_present' => '1',
            'formats' => [
                ['id' => $formatAutre->id, 'format' => 'Prix détourné', 'prix_fcfa' => 1],
            ],
        ])->assertSessionHasErrors('formats.0.id');

        $this->assertSame('Pot protégé', $formatAutre->fresh()->format);
        $this->assertSame(900, $formatAutre->fresh()->prix_fcfa);
        $this->assertSame('Miel cible', $mielCible->fresh()->nom);
    }

    public function test_un_miel_ne_peut_pas_perdre_son_dernier_format(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $miel = Produit::factory()->create([
            'categorie' => 'miel',
            'nom' => 'Miel avec un format',
            'format' => 'Pot de 500 g',
            'prix_fcfa' => 2500,
        ]);
        $format = $miel->formats()->create([
            'format' => 'Pot de 500 g',
            'prix_fcfa' => 2500,
        ]);
        $imagePath = UploadedFile::fake()->image('format.png')->storePublicly('formats-miel', 'public');
        $format->forceFill(['image_path' => $imagePath])->save();

        $this->actingAs($admin)->put(route('produits.update', $miel), [
            'nom' => 'Miel modifié',
            'formats_present' => '1',
            'formats' => [],
        ])->assertSessionHasErrors('formats');

        $miel->refresh();
        $this->assertSame('Miel avec un format', $miel->nom);
        $this->assertSame('Pot de 500 g', $miel->format);
        $this->assertSame(2500, $miel->prix_fcfa);
        $this->assertSame(1, $miel->formats()->count());
        $this->assertSame($format->fresh()->format, $miel->formats()->firstOrFail()->format);
        Storage::disk('public')->assertExists($format->fresh()->image_path);
    }

    public function test_un_miel_garde_la_difference_entre_prix_nul_et_prix_zero(): void
    {
        $admin = User::factory()->admin()->create();
        $miel = Produit::factory()->create(['categorie' => 'miel', 'nom' => 'Miel avec prix variables']);
        $formatSansPrix = $miel->formats()->create(['format' => 'Format sans prix', 'prix_fcfa' => null]);
        $formatZero = $miel->formats()->create(['format' => 'Format gratuit test', 'prix_fcfa' => 0]);

        $this->actingAs($admin)->put(route('produits.update', $miel), [
            'nom' => 'Miel avec prix variables',
            'formats_present' => '1',
            'formats' => [
                ['id' => $formatSansPrix->id, 'format' => 'Format sans prix', 'prix_fcfa' => null],
                ['id' => $formatZero->id, 'format' => 'Format gratuit test', 'prix_fcfa' => 0],
            ],
        ])->assertRedirect(route('admin-catalogue'))->assertSessionHasNoErrors();

        $this->assertNull($formatSansPrix->fresh()->prix_fcfa);
        $this->assertSame(0, $formatZero->fresh()->prix_fcfa);
        $this->assertNull($miel->fresh()->formats()->whereKey($formatSansPrix->id)->firstOrFail()->prix_fcfa);
    }

    public function test_un_miel_persiste_tous_ses_formats_et_prix_et_affiche_les_variantes_publiquement(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('produits.store'), [
            'categorie' => 'miel',
            'nom' => 'Miel de test',
            'formats_present' => '1',
            'formats' => [
                ['format' => 'Pot de 250 g', 'prix_fcfa' => 1200, 'image' => UploadedFile::fake()->image('pot.png')],
                ['format' => 'Pot de 1 kg', 'prix_fcfa' => 4000],
            ],
            'media_image' => UploadedFile::fake()->image('miel.png'),
        ])->assertRedirect(route('admin-catalogue'));

        $miel = Produit::query()->where('nom', 'Miel de test')->firstOrFail();
        $mediaDuMiel = $miel->media_path;
        $formats = $miel->formats()->get();
        $this->assertCount(2, $formats);
        $this->assertSame('Pot de 250 g', $formats[0]->format);
        $this->assertSame(1200, $formats[0]->prix_fcfa);
        $this->assertSame('Pot de 1 kg', $formats[1]->format);
        $this->assertSame(4000, $formats[1]->prix_fcfa);
        Storage::disk('public')->assertExists($formats[0]->image_path);
        Storage::disk('public')->assertExists($mediaDuMiel);

        $this->get(route('miel'))
            ->assertOk()
            ->assertSee('Pot de 250 g')
            ->assertSee('1 200 FCFA')
            ->assertSee('Pot de 1 kg')
            ->assertSee('4 000 FCFA')
            ->assertSee(Storage::disk('public')->url($formats[0]->image_path), false)
            ->assertSee(Storage::disk('public')->url($mediaDuMiel), false);

        $this->put(route('produits.update', $miel), [
            'nom' => 'Miel de test modifié',
            'description' => 'Description actualisée.',
            'formats_present' => '1',
            'formats' => [
                ['id' => $formats[0]->id, 'format' => 'Pot de 500 g', 'prix_fcfa' => 2300],
            ],
        ])->assertRedirect(route('admin-catalogue'));

        $formatModifie = $miel->fresh()->formats()->firstOrFail();
        $this->assertSame('Pot de 500 g', $formatModifie->format);
        $this->assertSame(2300, $formatModifie->prix_fcfa);
        $this->assertSame($formats[0]->image_path, $formatModifie->image_path);
        $this->assertSame(1, $miel->fresh()->formats()->count());
        $this->assertModelMissing($formats[1]);
        Storage::disk('public')->assertExists($formatModifie->image_path);

        $this->put(route('produits.update', $miel), [
            'nom' => 'Miel de test modifié',
            'formats_present' => '1',
            'formats' => [
                ['id' => $formatModifie->id, 'format' => 'Pot de 500 g', 'prix_fcfa' => 2300, 'remove_image' => '1'],
            ],
        ])->assertRedirect(route('admin-catalogue'));

        $this->assertNull($formatModifie->fresh()->image_path);
        Storage::disk('public')->assertMissing($formats[0]->image_path);
        Storage::disk('public')->assertExists($mediaDuMiel);

        $this->delete(route('produits.destroy', $miel))->assertRedirect(route('admin-catalogue'));

        $this->assertModelMissing($miel);
        Storage::disk('public')->assertMissing($mediaDuMiel);
    }

    public function test_la_suppression_d_un_produit_ne_supprime_pas_un_media_encore_reference(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $chemin = UploadedFile::fake()->image('partage.png')->storePublicly('produits', 'public');
        $premierProduit = Produit::factory()->make()->forceFill(['media_path' => $chemin, 'media_type' => 'image']);
        $premierProduit->save();
        Produit::factory()->make()->forceFill(['media_path' => $chemin, 'media_type' => 'image'])->save();

        $this->actingAs($admin)->delete(route('produits.destroy', $premierProduit))->assertRedirect(route('admin-catalogue'));

        Storage::disk('public')->assertExists($chemin);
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

    public function test_les_informations_de_format_et_prix_du_catalogue_sont_modifiables(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('produits.store'), [
            'categorie' => 'catalogue',
            'nom' => 'Produit formaté',
            'format' => 'Boîte de 20',
            'prix_fcfa' => 850,
        ])->assertRedirect(route('admin-catalogue'));

        $produit = Produit::query()->where('nom', 'Produit formaté')->firstOrFail();
        $this->assertSame('Boîte de 20', $produit->format);
        $this->assertSame(850, $produit->prix_fcfa);

        $this->put(route('produits.update', $produit), [
            'nom' => 'Produit formaté modifié',
            'format' => 'Boîte de 30',
            'prix_fcfa' => 1200,
        ])->assertRedirect(route('admin-catalogue'));

        $this->assertSame('Boîte de 30', $produit->fresh()->format);
        $this->assertSame(1200, $produit->fresh()->prix_fcfa);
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
        $this->assertNull($produit->media_path);
        $this->assertNull($produit->media_type);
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
