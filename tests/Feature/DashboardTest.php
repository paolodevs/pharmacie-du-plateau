<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Models\Garde;
use App\Models\JournalAction;
use App\Models\TachePlanning;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function demande(User $client, array $attributs = []): Demande
    {
        $demande = new Demande;
        $demande->forceFill(array_merge([
            'user_id' => $client->id,
            'type' => 'disponibilite',
            'message' => 'Contenu confidentiel de test',
            'statut' => 'nouvelle',
        ], $attributs))->save();

        return $demande;
    }

    private function tache(User $employe, string $date, array $attributs = []): TachePlanning
    {
        $tache = new TachePlanning;
        $tache->forceFill(array_merge([
            'user_id' => $employe->id,
            'date' => $date,
            'titre' => 'Tâche confidentielle de test',
        ], $attributs))->save();

        return $tache;
    }

    public function test_admin_dashboard_affiche_les_agregats_reels_sans_donnees_de_client(): void
    {
        $this->travelTo('2026-12-11 12:00:00');

        $admin = User::factory()->admin()->create(['name' => 'ADMINISTRATRICE-TEST']);
        $client = User::factory()->create(['name' => 'CLIENT-NAME-PRIVATE']);
        User::factory()->inactif()->create(['name' => 'CLIENT-INACTIF']);
        $clientSupprime = User::factory()->create(['name' => 'CLIENT-SUPPRIME']);
        $clientSupprime->forceFill(['supprime_le' => now()])->save();
        $employe = User::factory()->employe()->create(['name' => 'EMPLOYE-TEST']);
        User::factory()->employe()->inactif()->create(['name' => 'EMPLOYE-INACTIF']);

        $this->demande($client, ['message' => 'DEMANDE-CONTENU-PRIVATE']);
        $this->demande($client, ['statut' => 'en_cours']);
        $this->demande($client, ['statut' => 'traitee', 'traitee_le' => '2026-12-10 14:30:00']);
        $this->demande($client, ['statut' => 'traitee', 'traitee_le' => '2026-12-11 08:15:00']);
        $this->demande($client, ['statut' => 'traitee', 'traitee_le' => '2026-12-06 23:59:00']);

        $this->tache($employe, '2026-12-07', [
            'terminee_le' => '2026-12-10 16:00:00',
            'verifiee_le' => '2026-12-11 09:00:00',
        ]);
        $this->tache($employe, '2026-12-13');
        $this->tache($employe, '2026-12-14', [
            'terminee_le' => '2026-12-14 08:00:00',
            'verifiee_le' => '2026-12-14 09:00:00',
        ]);

        JournalAction::create([
            'user_id' => $admin->id,
            'auteur' => 'ADMINISTRATRICE-AUTEURE',
            'action' => 'garde.creee',
            'details' => ['contenu' => 'JOURNAL-DETAIL-PRIVATE'],
        ]);

        $response = $this->actingAs($admin)->get(route('admin'));

        $response->assertOk()
            ->assertSee('data-metric="nouvelles" data-count-up="1">1', false)
            ->assertSee('data-metric="en_cours" data-count-up="1">1', false)
            ->assertSee('data-metric="traitees_semaine" data-count-up="2">2', false)
            ->assertSee('data-metric="traitees_aujourdhui" data-count-up="1">1', false)
            ->assertSee('data-metric="clients_actifs" data-count-up="1">1', false)
            ->assertSee('data-metric="personnel_actif" data-count-up="2">2', false)
            ->assertSee('data-metric="taches_total" data-count-up="2">2', false)
            ->assertSee('1 tâche terminée · 1 vérifiée')
            ->assertSee('Garde créée')
            ->assertSee('ADMINISTRATRICE-AUTEURE')
            ->assertSee(route('file-pro'), false)
            ->assertSee(route('admin-clients'), false)
            ->assertSee(route('admin-comptes'), false)
            ->assertSee(route('planning-equipe'), false)
            ->assertSee(route('admin-planning'), false)
            ->assertSee(route('journal-actions'), false)
            ->assertDontSee('CLIENT-NAME-PRIVATE')
            ->assertDontSee('DEMANDE-CONTENU-PRIVATE')
            ->assertDontSee('JOURNAL-DETAIL-PRIVATE');
    }

    public function test_le_comptage_hebdomadaire_inclut_dimanche_2359_et_exclut_lundi_minuit_suivant(): void
    {
        $this->travelTo('2026-12-13 23:59:00');

        $client = User::factory()->create();
        $this->demande($client, [
            'statut' => 'traitee',
            'traitee_le' => '2026-12-13 23:59:00',
        ]);
        $this->demande($client, [
            'statut' => 'traitee',
            'traitee_le' => '2026-12-14 00:00:00',
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin'))
            ->assertOk()
            ->assertSee('data-metric="traitees_semaine" data-count-up="1">1', false)
            ->assertSee('data-metric="traitees_aujourdhui" data-count-up="1">1', false);

        $this->travelTo('2026-12-14 00:00:00');

        $this->get(route('admin'))
            ->assertOk()
            ->assertSee('data-metric="traitees_semaine" data-count-up="1">1', false)
            ->assertSee('data-metric="traitees_aujourdhui" data-count-up="1">1', false);
    }

    public function test_la_garde_passee_est_exclue_et_la_garde_en_cours_est_affichee(): void
    {
        $this->travelTo('2026-12-11 12:00:00');

        Garde::create(['debut' => '2026-12-01', 'fin' => '2026-12-10']);
        Garde::create(['debut' => '2026-12-10', 'fin' => '2026-12-11']);
        Garde::create(['debut' => '2026-12-12', 'fin' => '2026-12-13']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin'))
            ->assertOk()
            ->assertSee('Garde en cours')
            ->assertSee('Du 10/12/2026 au 11/12/2026')
            ->assertDontSee('12/12/2026');
    }

    public function test_la_garde_a_venir_est_marquee_comme_non_commencee(): void
    {
        $this->travelTo('2026-12-11 12:00:00');

        Garde::create(['debut' => '2026-12-10', 'fin' => '2026-12-10']);
        Garde::create(['debut' => '2026-12-12', 'fin' => '2026-12-13']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin'))
            ->assertOk()
            ->assertSee('Prochaine garde')
            ->assertSee('Du 12/12/2026 au 13/12/2026')
            ->assertDontSee('Garde en cours');
    }

    public function test_sans_garde_ni_action_le_tableau_affiche_les_messages_vides(): void
    {
        $this->travelTo('2026-12-11 12:00:00');

        Garde::create(['debut' => '2026-12-01', 'fin' => '2026-12-10']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin'))
            ->assertOk()
            ->assertSee('data-metric="nouvelles" data-count-up="0">0', false)
            ->assertSee('data-metric="en_cours" data-count-up="0">0', false)
            ->assertSee('data-metric="traitees_semaine" data-count-up="0">0', false)
            ->assertSee('data-metric="traitees_aujourdhui" data-count-up="0">0', false)
            ->assertSee('data-metric="clients_actifs" data-count-up="0">0', false)
            ->assertSee('data-metric="taches_total" data-count-up="0">0', false)
            ->assertSee('Aucune demande')
            ->assertSee('Aucune garde prévue')
            ->assertSee('Aucune action');
    }

    public function test_le_journal_affiche_huit_actions_recentes_sans_leurs_details(): void
    {
        $this->travelTo('2026-12-11 12:00:00');

        $admin = User::factory()->admin()->create();

        foreach (range(1, 9) as $numero) {
            JournalAction::create([
                'user_id' => $admin->id,
                'auteur' => sprintf('ACTEUR-%02d', $numero),
                'action' => 'garde.creee',
                'details' => ['secret' => sprintf('DETAIL-PRIVE-%02d', $numero)],
                'created_at' => now()->addMinutes($numero),
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin'));

        $response->assertOk()->assertSee('Garde créée')->assertDontSee('ACTEUR-01')->assertDontSee('DETAIL-PRIVE-');

        foreach (range(2, 9) as $numero) {
            $response->assertSee(sprintf('ACTEUR-%02d', $numero));
        }
    }

    public function test_le_tableau_est_interdit_aux_employes_clients_et_invites(): void
    {
        $employe = User::factory()->employe()->create();
        $employe->forceFill(['permissions' => Permissions::cles()])->save();

        $this->actingAs($employe)->get(route('admin'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin'))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('admin'))->assertRedirect(route('login'));
    }
}
