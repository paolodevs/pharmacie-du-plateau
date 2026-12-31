<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\Publication;
use App\Models\User;
use Database\Seeders\PublicationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_publique_affiche_seulement_les_publications_publiees_et_echues(): void
    {
        $visible = Publication::factory()->create([
            'titre' => 'ARTICLE-PUBLIE-UNIQUE',
            'statut' => 'publie',
            'publie_le' => now()->subDay(),
        ]);
        Publication::factory()->create([
            'titre' => 'ARTICLE-BROUILLON-UNIQUE',
            'statut' => 'brouillon',
            'publie_le' => now()->subDay(),
        ]);
        Publication::factory()->create([
            'titre' => 'ARTICLE-RETIRE-UNIQUE',
            'statut' => 'retire',
            'publie_le' => now()->subDay(),
        ]);
        Publication::factory()->create([
            'titre' => 'ARTICLE-FUTUR-UNIQUE',
            'statut' => 'publie',
            'publie_le' => now()->addDay(),
        ]);

        $this->get(route('sensibilisation'))
            ->assertOk()
            ->assertSee($visible->titre)
            ->assertDontSee('ARTICLE-BROUILLON-UNIQUE')
            ->assertDontSee('ARTICLE-RETIRE-UNIQUE')
            ->assertDontSee('ARTICLE-FUTUR-UNIQUE');

        $this->get(route('publication.show', $visible->slug))->assertOk();
        $this->get(route('publication.show', 'article-brouillon-unique'))->assertNotFound();
        $this->get(route('publication.show', 'article-retire-unique'))->assertNotFound();
        $this->get(route('publication.show', 'article-futur-unique'))->assertNotFound();
    }

    public function test_la_liste_publique_est_paginee_par_neuf_et_triee_des_plus_recentes_aux_plus_anciennes(): void
    {
        foreach (range(1, 10) as $numero) {
            Publication::factory()->create([
                'titre' => sprintf('ARTICLE-ORDRE-%02d', $numero),
                'statut' => 'publie',
                'publie_le' => now()->subDays($numero),
            ]);
        }

        $this->get(route('sensibilisation'))
            ->assertOk()
            ->assertSee('ARTICLE-ORDRE-01')
            ->assertSee('ARTICLE-ORDRE-09')
            ->assertDontSee('ARTICLE-ORDRE-10')
            ->assertSeeInOrder(['ARTICLE-ORDRE-01', 'ARTICLE-ORDRE-02']);

        $this->get(route('sensibilisation', ['page' => 2]))
            ->assertOk()
            ->assertSee('ARTICLE-ORDRE-10');
    }

    public function test_un_employe_sans_permission_ne_peut_pas_gerer_les_publications_et_un_employe_autorise_le_peut(): void
    {
        Storage::fake('public');

        $this->get(route('admin-publications'))->assertRedirect(route('login'));

        $sansPermission = User::factory()->employe()->create();
        $this->actingAs($sansPermission)->get(route('admin-publications'))->assertForbidden();
        $this->post(route('publications.store'), [
            'titre' => 'Refusée',
            'resume' => 'Résumé',
            'contenu' => 'Contenu',
            'image_publication' => UploadedFile::fake()->image('refusee.jpg'),
        ])->assertForbidden();
        $this->assertSame([], Storage::disk('public')->allFiles('publications'));

        $employeAutorise = User::factory()->employe()->create();
        $employeAutorise->forceFill(['permissions' => ['publications.gerer']])->save();

        $this->actingAs($employeAutorise)->post(route('publications.store'), [
            'titre' => 'Publication de test',
            'resume' => 'Résumé de test',
            'contenu' => 'Contenu de test',
            'statut' => 'publie',
        ])->assertRedirect(route('admin-publications'));

        $publication = Publication::query()->where('titre', 'Publication de test')->firstOrFail();
        $this->assertSame('brouillon', $publication->statut);
        $this->assertNull($publication->publie_le);
        $this->assertNull($publication->media_path);
    }

    public function test_une_image_est_enregistree_et_affichee_sur_la_page_publique(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('publications.store'), [
            'titre' => 'Publication avec image',
            'resume' => 'Résumé de publication',
            'contenu' => 'Contenu informatif.',
            'image_publication' => UploadedFile::fake()->image('photo-sensibilisation.jpg'),
        ])->assertRedirect(route('admin-publications'));

        $publication = Publication::query()->where('titre', 'Publication avec image')->firstOrFail();
        $this->assertSame('image', $publication->media_type);
        $this->assertNotSame('photo-sensibilisation.jpg', basename($publication->media_path));
        $this->assertStringStartsWith('publications/', $publication->media_path);
        Storage::disk('public')->assertExists($publication->media_path);

        $publication->publier();
        $urlMedia = Storage::disk('public')->url($publication->media_path);

        $this->get(route('sensibilisation'))
            ->assertOk()
            ->assertSee($urlMedia);
        $this->get(route('publication.show', $publication->slug))
            ->assertOk()
            ->assertSee($urlMedia);
    }

    public function test_une_video_est_enregistree_et_affichee_avec_des_controles_publics(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('publications.store'), [
            'titre' => 'Publication avec vidéo',
            'resume' => 'Résumé de publication',
            'contenu' => 'Contenu informatif.',
            'video_publication' => UploadedFile::fake()->create('sensibilisation.webm', 100, 'video/webm'),
        ])->assertRedirect(route('admin-publications'));

        $publication = Publication::query()->where('titre', 'Publication avec vidéo')->firstOrFail();
        $this->assertSame('video', $publication->media_type);
        Storage::disk('public')->assertExists($publication->media_path);

        $publication->publier();

        $this->get(route('publication.show', $publication->slug))
            ->assertOk()
            ->assertSee('<video', false)
            ->assertSee(Storage::disk('public')->url($publication->media_path));
    }

    public function test_la_modification_conserve_remplace_et_supprime_le_media_uniquement_sur_demande(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('publications.store'), [
            'titre' => 'Publication à modifier',
            'resume' => 'Résumé initial',
            'contenu' => 'Contenu initial',
            'image_publication' => UploadedFile::fake()->image('premiere-image.jpg'),
        ])->assertRedirect(route('admin-publications'));

        $publication = Publication::query()->where('titre', 'Publication à modifier')->firstOrFail();
        $ancienChemin = $publication->media_path;

        $this->get(route('publications.edit', $publication))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($ancienChemin));

        $this->put(route('publications.update', $publication), [
            'titre' => 'Publication modifiée',
            'resume' => 'Résumé modifié',
            'contenu' => 'Contenu modifié',
        ])->assertRedirect(route('admin-publications'));

        $this->assertSame($ancienChemin, $publication->fresh()->media_path);
        Storage::disk('public')->assertExists($ancienChemin);

        $this->put(route('publications.update', $publication), [
            'titre' => 'Publication modifiée',
            'resume' => 'Résumé modifié',
            'contenu' => 'Contenu modifié',
            'image_publication' => UploadedFile::fake()->image('seconde-image.jpg'),
        ])->assertRedirect(route('admin-publications'));

        $nouveauChemin = $publication->fresh()->media_path;
        $this->assertNotSame($ancienChemin, $nouveauChemin);
        Storage::disk('public')->assertMissing($ancienChemin);
        Storage::disk('public')->assertExists($nouveauChemin);

        $this->put(route('publications.update', $publication), [
            'titre' => 'Publication modifiée',
            'resume' => 'Résumé modifié',
            'contenu' => 'Contenu modifié',
            'supprimer_media' => '1',
        ])->assertRedirect(route('admin-publications'));

        $this->assertNull($publication->fresh()->media_path);
        $this->assertNull($publication->fresh()->media_type);
        Storage::disk('public')->assertMissing($nouveauChemin);
    }

    public function test_les_fichiers_non_autorises_et_le_choix_simultane_image_video_sont_refuses(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->from(route('publications.create'))->post(route('publications.store'), [
            'titre' => 'Fichier interdit',
            'resume' => 'Résumé',
            'contenu' => 'Contenu',
            'image_publication' => UploadedFile::fake()->create('fichier.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('image_publication');

        $this->from(route('publications.create'))->post(route('publications.store'), [
            'titre' => 'Deux médias',
            'resume' => 'Résumé',
            'contenu' => 'Contenu',
            'image_publication' => UploadedFile::fake()->image('image.jpg'),
            'video_publication' => UploadedFile::fake()->create('video.webm', 100, 'video/webm'),
        ])->assertSessionHasErrors(['image_publication', 'video_publication']);

        $this->from(route('publications.create'))->post(route('publications.store'), [
            'titre' => 'Image trop volumineuse',
            'resume' => 'Résumé',
            'contenu' => 'Contenu',
            'image_publication' => UploadedFile::fake()->image('image-trop-grande.jpg')->size(10241),
        ])->assertSessionHasErrors('image_publication');

        $this->from(route('publications.create'))->post(route('publications.store'), [
            'titre' => 'Vidéo trop volumineuse',
            'resume' => 'Résumé',
            'contenu' => 'Contenu',
            'video_publication' => UploadedFile::fake()->create('video-trop-grande.webm', 100, 'video/webm')->size(102401),
        ])->assertSessionHasErrors('video_publication');

        $this->from(route('publications.create'))->post(route('publications.store'), [
            'titre' => 'Format vidéo interdit',
            'resume' => 'Résumé',
            'contenu' => 'Contenu',
            'video_publication' => UploadedFile::fake()->create('video.ogv', 100, 'video/ogg'),
        ])->assertSessionHasErrors('video_publication');

        $this->from(route('publications.create'))->post(route('publications.store'), [
            'titre' => '',
            'resume' => '',
            'contenu' => '',
        ])->assertSessionHasErrors(['titre', 'resume', 'contenu']);

        $this->assertSame(0, Publication::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles('publications'));
    }

    public function test_une_publication_sans_media_ne_recoit_pas_une_image_de_remplacement_factice(): void
    {
        $publication = Publication::factory()->create([
            'titre' => 'Publication sans média',
            'statut' => 'publie',
            'publie_le' => now()->subMinute(),
        ]);

        $this->get(route('sensibilisation'))
            ->assertOk()
            ->assertSee('Aucun média associé à cette publication.')
            ->assertDontSee('facade-vue-large.jpg');

        $this->get(route('publication.show', $publication->slug))
            ->assertOk()
            ->assertSee('Aucun média associé à cette publication.')
            ->assertDontSee('src="'.asset('assets/images/pharmacie/facade-vue-large.jpg').'"', false);
    }

    public function test_la_suppression_d_une_publication_ne_supprime_pas_un_media_partage(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $cheminMedia = 'publications/media-partage.jpg';
        Storage::disk('public')->put($cheminMedia, 'contenu de test');

        $publicationSupprimee = Publication::factory()->create();
        $publicationSupprimee->forceFill(['media_path' => $cheminMedia, 'media_type' => 'image'])->save();
        $publicationConservantLeMedia = Publication::factory()->create();
        $publicationConservantLeMedia->forceFill(['media_path' => $cheminMedia, 'media_type' => 'image'])->save();

        $this->actingAs($admin)->delete(route('publications.destroy', $publicationSupprimee))
            ->assertRedirect(route('admin-publications'));

        Storage::disk('public')->assertExists($cheminMedia);
        $this->assertDatabaseHas('publications', ['id' => $publicationConservantLeMedia->id]);
    }

    public function test_le_slug_est_unique_et_ne_change_pas_lors_de_la_modification_du_titre(): void
    {
        $admin = User::factory()->admin()->create();
        $premiere = Publication::factory()->create(['titre' => 'Titre identique']);
        $seconde = Publication::factory()->create(['titre' => 'Titre identique']);

        $this->assertSame('titre-identique', $premiere->slug);
        $this->assertSame('titre-identique-2', $seconde->slug);

        $this->actingAs($admin)->put(route('publications.update', $premiere), [
            'titre' => 'Titre modifié',
            'resume' => 'Résumé modifié',
            'contenu' => 'Contenu modifié',
        ])->assertRedirect(route('admin-publications'));

        $this->assertSame('titre-identique', $premiere->fresh()->slug);
        $this->assertSame('Titre modifié', $premiere->fresh()->titre);
    }

    public function test_le_contenu_html_est_affiche_comme_texte_echappe(): void
    {
        $publication = Publication::factory()->create([
            'titre' => 'Article avec texte HTML',
            'statut' => 'publie',
            'publie_le' => now()->subMinute(),
            'contenu' => '<script>alert("marqueur")</script>',
        ]);

        $this->get(route('publication.show', $publication->slug))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;marqueur&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("marqueur")</script>', false);
    }

    public function test_une_publication_publiee_ne_peut_pas_etre_supprimee(): void
    {
        $admin = User::factory()->admin()->create();
        $publication = Publication::factory()->create([
            'statut' => 'publie',
            'publie_le' => now()->subDay(),
        ]);

        $this->actingAs($admin)
            ->delete(route('publications.destroy', $publication))
            ->assertForbidden();

        $this->assertDatabaseHas('publications', ['id' => $publication->id]);
    }

    public function test_les_actions_de_publication_changent_le_statut_et_preservent_la_premiere_date_de_publication(): void
    {
        $admin = User::factory()->admin()->create();
        $publication = Publication::factory()->create(['statut' => 'brouillon', 'publie_le' => null]);

        $this->actingAs($admin)
            ->get(route('admin-publications'))
            ->assertOk()
            ->assertSee($publication->titre);

        $this->get(route('publications.create'))->assertOk();
        $this->get(route('publications.edit', $publication))
            ->assertOk();

        $this->put(route('publications.publier', $publication))->assertRedirect();
        $dateInitiale = $publication->fresh()->publie_le;
        $this->assertSame('publie', $publication->fresh()->statut);
        $this->assertNotNull($dateInitiale);

        $this->put(route('publications.retirer', $publication))->assertRedirect();
        $this->assertSame('retire', $publication->fresh()->statut);

        $this->put(route('publications.brouillon', $publication))->assertRedirect();
        $this->assertSame('brouillon', $publication->fresh()->statut);

        $this->travelTo($dateInitiale->copy()->addDay());
        $this->put(route('publications.publier', $publication))->assertRedirect();
        $this->assertSame($dateInitiale->toDateTimeString(), $publication->fresh()->publie_le->toDateTimeString());

        $this->put(route('publications.retirer', $publication))->assertRedirect();
        $this->delete(route('publications.destroy', $publication))->assertRedirect(route('admin-publications'));
        $this->assertDatabaseMissing('publications', ['id' => $publication->id]);
    }

    public function test_l_ancienne_route_redirige_vers_l_article_correspondant_ou_la_liste(): void
    {
        $publication = Publication::factory()->create([
            'titre' => 'Bien s’informer avant une consultation',
            'statut' => 'publie',
            'publie_le' => now()->subDay(),
        ]);

        $this->get(route('article-prevention'))
            ->assertStatus(301)
            ->assertRedirect(route('publication.show', $publication->slug));

        $publication->retirer();
        $this->get(route('article-prevention'))
            ->assertStatus(301)
            ->assertRedirect(route('sensibilisation'));
    }

    public function test_le_journal_enregistre_les_actions_sans_le_contenu_de_la_publication(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('publications.store'), [
            'titre' => 'Publication journalisée',
            'resume' => 'Résumé journalisé',
            'contenu' => 'MARQUEUR-CONTENU-PRIVE',
        ])->assertRedirect(route('admin-publications'));

        $action = JournalAction::query()->where('action', 'publication.creee')->firstOrFail();
        $this->assertSame('Publication créée', $action->libelle());
        $this->assertNull($action->details);
        $this->assertSame('Publication', $action->cible_type);
        $this->assertStringNotContainsString('MARQUEUR-CONTENU-PRIVE', json_encode($action->toArray()));
    }

    public function test_le_seeder_de_publications_est_idempotent_et_ne_remplace_pas_une_modification(): void
    {
        $seeder = app(PublicationSeeder::class);
        $seeder->run();
        $publication = Publication::query()->where('slug', Str::slug('Bien s’informer avant une consultation'))->firstOrFail();
        $publication->update(['resume' => 'Résumé modifié par l’équipe']);

        $seeder->run();

        $this->assertSame(4, Publication::query()->count());
        $this->assertSame('Résumé modifié par l’équipe', $publication->fresh()->resume);
    }
}
