<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\Publication;
use App\Models\User;
use Database\Seeders\PublicationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $sansPermission = User::factory()->employe()->create();
        $this->actingAs($sansPermission)->get(route('admin-publications'))->assertForbidden();
        $this->post(route('publications.store'), [
            'titre' => 'Refusée',
            'resume' => 'Résumé',
            'contenu' => 'Contenu',
        ])->assertForbidden();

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
