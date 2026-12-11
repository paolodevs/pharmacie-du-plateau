<?php

namespace Tests\Feature;

use App\Models\Garde;
use App\Models\JournalAction;
use App\Models\Poste;
use App\Models\TachePlanning;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanningTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create(['name' => 'Admin Test']);
    }

    private function employe(string $nom = 'Employé', ?Poste $poste = null): User
    {
        $u = User::factory()->employe()->create(['name' => $nom]);
        $u->poste_id = $poste?->id;
        $u->save();

        return $u;
    }

    private function tache(User $u, array $attrs = []): TachePlanning
    {
        return TachePlanning::create(array_merge(['user_id' => $u->id, 'date' => today()->toDateString(), 'titre' => 'Ranger les rayons'], $attrs));
    }

    private function direction(array $postesVisibles): User
    {
        $poste = Poste::create(['nom' => 'Direction '.uniqid(), 'direction' => true, 'permissions' => []]);
        $u = $this->employe('Directrice', $poste);
        $u->planning_postes = $postesVisibles;
        $u->save();

        return $u;
    }

    /* ---------- Mon planning ---------- */

    public function test_le_personnel_ajoute_ses_taches(): void
    {
        $e = $this->employe();

        $this->actingAs($e)->post(route('planning.store'), ['titre' => 'Inventaire', 'date' => today()->toDateString()])->assertSessionHasNoErrors();

        $t = TachePlanning::firstOrFail();
        $this->assertSame($e->id, $t->user_id);
        $this->assertFalse($t->estTerminee());
        $this->actingAs($e)->get(route('mon-planning'))->assertOk()->assertSee('Inventaire');
    }

    public function test_validation_de_l_ajout(): void
    {
        $e = $this->employe();

        $this->actingAs($e)->post(route('planning.store'), ['titre' => '', 'date' => today()->toDateString()])->assertSessionHasErrors('titre');
        $this->actingAs($e)->post(route('planning.store'), ['titre' => 'x', 'date' => 'demain'])->assertSessionHasErrors('date');
        $this->actingAs($e)->post(route('planning.store'), ['titre' => str_repeat('a', 161), 'date' => today()->toDateString()])->assertSessionHasErrors('titre');
        $this->assertSame(0, TachePlanning::count());
    }

    public function test_les_clients_n_ont_pas_de_planning(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)->get(route('mon-planning'))->assertForbidden();
        $this->actingAs($client)->post(route('planning.store'), ['titre' => 'x', 'date' => today()->toDateString()])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('mon-planning'))->assertRedirect(route('login'));
    }

    public function test_on_ne_touche_pas_aux_taches_d_un_collegue(): void
    {
        $a = $this->employe('A');
        $b = $this->employe('B');
        $t = $this->tache($a);

        $this->actingAs($b)->put(route('planning.update', $t), ['titre' => 'Piraté', 'date' => today()->toDateString()])->assertNotFound();
        $this->actingAs($b)->put(route('planning.terminer', $t))->assertNotFound();
        $this->actingAs($b)->delete(route('planning.destroy', $t))->assertNotFound();

        $t->refresh();
        $this->assertSame('Ranger les rayons', $t->titre);
        $this->assertFalse($t->estTerminee());
    }

    public function test_bouton_tache_terminee_puis_rouvrir(): void
    {
        $e = $this->employe();
        $t = $this->tache($e);

        $this->actingAs($e)->put(route('planning.terminer', $t))->assertSessionHasNoErrors();
        $this->assertTrue($t->fresh()->estTerminee());

        $this->actingAs($e)->put(route('planning.terminer', $t))->assertSessionHasNoErrors();
        $this->assertFalse($t->fresh()->estTerminee());
    }

    public function test_une_tache_terminee_ne_se_modifie_ni_ne_se_supprime(): void
    {
        $e = $this->employe();
        $t = $this->tache($e);
        $this->actingAs($e)->put(route('planning.terminer', $t));

        $this->actingAs($e)->put(route('planning.update', $t), ['titre' => 'Autre', 'date' => today()->toDateString()])->assertSessionHasErrors('tache');
        $this->actingAs($e)->delete(route('planning.destroy', $t))->assertSessionHasErrors('tache');
        $this->assertSame('Ranger les rayons', $t->fresh()->titre);
    }

    public function test_modifier_et_supprimer_une_tache_a_faire(): void
    {
        $e = $this->employe();
        $t = $this->tache($e);

        $this->actingAs($e)->put(route('planning.update', $t), ['titre' => 'Commande grossiste', 'date' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('Commande grossiste', $t->fresh()->titre);

        $this->actingAs($e)->delete(route('planning.destroy', $t))->assertSessionHasNoErrors();
        $this->assertNull($t->fresh());
    }

    public function test_l_etat_terminee_ne_vient_jamais_du_formulaire(): void
    {
        $e = $this->employe();

        $this->actingAs($e)->post(route('planning.store'), [
            'titre' => 'Triche', 'date' => today()->toDateString(), 'terminee_le' => now()->toDateTimeString(), 'verifiee_le' => now()->toDateTimeString(), 'user_id' => 999,
        ]);

        $t = TachePlanning::firstOrFail();
        $this->assertNull($t->terminee_le);
        $this->assertNull($t->verifiee_le);
        $this->assertSame($e->id, $t->user_id);
    }

    public function test_navigation_par_semaine_et_semaine_invalide(): void
    {
        $e = $this->employe();
        $this->tache($e, ['titre' => 'CETTE-SEMAINE']);
        $this->tache($e, ['titre' => 'SEMAINE-SUIVANTE', 'date' => today()->addWeek()->toDateString()]);

        $this->actingAs($e)->get(route('mon-planning'))->assertSee('CETTE-SEMAINE')->assertDontSee('SEMAINE-SUIVANTE');
        $this->actingAs($e)->get(route('mon-planning', ['semaine' => today()->addWeek()->toDateString()]))->assertSee('SEMAINE-SUIVANTE')->assertDontSee('CETTE-SEMAINE');
        $this->actingAs($e)->get(route('mon-planning', ['semaine' => 'n-importe-quoi']))->assertOk()->assertSee('CETTE-SEMAINE');
        $this->actingAs($e)->get('/mon-planning?semaine[]=1')->assertOk();
        $this->actingAs($e)->get(route('mon-planning', ['semaine' => '2026-02-31']))->assertOk();
    }

    public function test_mon_planning_ne_montre_que_mes_taches(): void
    {
        $a = $this->employe('A');
        $b = $this->employe('B');
        $this->tache($a, ['titre' => 'TACHE-DE-A']);
        $this->tache($b, ['titre' => 'TACHE-DE-B']);

        $this->actingAs($a)->get(route('mon-planning'))->assertSee('TACHE-DE-A')->assertDontSee('TACHE-DE-B');
    }

    /* ---------- Planning de l'équipe ---------- */

    public function test_l_admin_voit_tout_le_personnel(): void
    {
        $this->tache($this->employe('Aminata'), ['titre' => 'TACHE-AMINATA']);
        $this->tache($this->employe('Brice'), ['titre' => 'TACHE-BRICE']);

        $this->actingAs($this->admin())->get(route('planning-equipe'))->assertOk()
            ->assertSee('TACHE-AMINATA')->assertSee('TACHE-BRICE');
    }

    public function test_un_employe_ordinaire_ne_voit_pas_le_planning_de_l_equipe(): void
    {
        $this->actingAs($this->employe())->get(route('planning-equipe'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('planning-equipe'))->assertForbidden();
    }

    public function test_la_direction_voit_seulement_les_postes_accordes(): void
    {
        $caisse = Poste::create(['nom' => 'Caissier', 'permissions' => []]);
        $stage = Poste::create(['nom' => 'Stagiaire', 'permissions' => []]);
        $this->tache($this->employe('Cécile', $caisse), ['titre' => 'TACHE-CAISSE']);
        $this->tache($this->employe('Stéphane', $stage), ['titre' => 'TACHE-STAGE']);

        $directrice = $this->direction([$caisse->id]);

        $this->actingAs($directrice)->get(route('planning-equipe'))->assertOk()
            ->assertSee('TACHE-CAISSE')->assertDontSee('TACHE-STAGE');
    }

    public function test_une_direction_sans_poste_accorde_n_a_aucun_acces(): void
    {
        $this->actingAs($this->direction([]))->get(route('planning-equipe'))->assertForbidden();
    }

    public function test_la_direction_ne_verifie_pas_les_taches(): void
    {
        $caisse = Poste::create(['nom' => 'Caissier', 'permissions' => []]);
        $t = $this->tache($this->employe('Cécile', $caisse));
        $t->forceFill(['terminee_le' => now()])->save();

        $this->actingAs($this->direction([$caisse->id]))->put(route('planning.verifier', $t))->assertForbidden();
        $this->assertFalse($t->fresh()->estVerifiee());
    }

    public function test_l_admin_verifie_puis_annule(): void
    {
        $admin = $this->admin();
        $t = $this->tache($this->employe());
        $t->forceFill(['terminee_le' => now()])->save();

        $this->actingAs($admin)->put(route('planning.verifier', $t))->assertSessionHasNoErrors();
        $this->assertTrue($t->fresh()->estVerifiee());
        $this->assertSame($admin->id, $t->fresh()->verifiee_par_id);
        $this->assertDatabaseHas('journal_actions', ['action' => 'planning.verifiee', 'cible_id' => $t->id]);

        $this->actingAs($admin)->put(route('planning.verifier', $t))->assertSessionHasNoErrors();
        $this->assertFalse($t->fresh()->estVerifiee());
    }

    public function test_on_ne_verifie_pas_une_tache_non_terminee(): void
    {
        $t = $this->tache($this->employe());

        $this->actingAs($this->admin())->put(route('planning.verifier', $t))->assertSessionHasErrors('tache');
        $this->assertFalse($t->fresh()->estVerifiee());
    }

    public function test_une_tache_verifiee_est_figee_pour_l_employe(): void
    {
        $e = $this->employe();
        $t = $this->tache($e);
        $this->actingAs($e)->put(route('planning.terminer', $t));
        $this->actingAs($this->admin())->put(route('planning.verifier', $t));

        $this->actingAs($e)->put(route('planning.terminer', $t))->assertSessionHasErrors('tache');
        $this->assertTrue($t->fresh()->estTerminee());
    }

    public function test_le_journal_ne_contient_pas_le_titre_de_la_tache(): void
    {
        $t = $this->tache($this->employe(), ['titre' => 'TITRE-PRIVE']);
        $t->forceFill(['terminee_le' => now()])->save();
        $this->actingAs($this->admin())->put(route('planning.verifier', $t));

        $this->assertStringNotContainsString('TITRE-PRIVE', json_encode(JournalAction::all()->toArray()));
    }

    public function test_les_taches_disparaissent_avec_le_compte_supprime(): void
    {
        $e = $this->employe();
        $this->tache($e);
        $e->delete();

        $this->assertSame(0, TachePlanning::count());
    }

    /* ---------- Fréquence des gardes ---------- */

    public function test_par_defaut_une_garde_de_7_jours_toutes_les_3_semaines(): void
    {
        $this->actingAs($this->admin())->post(route('gardes.generer'), ['debut' => '2027-01-04', 'nombre' => 2])->assertSessionHasNoErrors();

        $gardes = Garde::orderBy('debut')->get();
        $this->assertCount(2, $gardes);
        $this->assertSame('2027-01-04', $gardes[0]->debut->format('Y-m-d'));
        $this->assertSame('2027-01-10', $gardes[0]->fin->format('Y-m-d'));
        $this->assertSame('2027-01-25', $gardes[1]->debut->format('Y-m-d'));
    }

    public function test_intervalle_et_duree_modifiables(): void
    {
        $this->actingAs($this->admin())->post(route('gardes.generer'), [
            'debut' => '2027-01-04', 'nombre' => 3, 'intervalle_semaines' => 2, 'duree_jours' => 3,
        ])->assertSessionHasNoErrors();

        $gardes = Garde::orderBy('debut')->get();
        $this->assertCount(3, $gardes);
        $this->assertSame('2027-01-06', $gardes[0]->fin->format('Y-m-d')); // 3 jours : du 4 au 6
        $this->assertSame('2027-01-18', $gardes[1]->debut->format('Y-m-d')); // 2 semaines plus tard
        $this->assertSame('2027-02-01', $gardes[2]->debut->format('Y-m-d'));
    }

    public function test_valeurs_de_frequence_invalides(): void
    {
        $admin = $this->admin();
        $base = ['debut' => '2027-01-04', 'nombre' => 2];

        $this->actingAs($admin)->post(route('gardes.generer'), $base + ['intervalle_semaines' => 0])->assertSessionHasErrors('intervalle_semaines');
        $this->actingAs($admin)->post(route('gardes.generer'), $base + ['intervalle_semaines' => 13])->assertSessionHasErrors('intervalle_semaines');
        $this->actingAs($admin)->post(route('gardes.generer'), $base + ['duree_jours' => 15])->assertSessionHasErrors('duree_jours');
        $this->actingAs($admin)->post(route('gardes.generer'), $base + ['duree_jours' => 'abc'])->assertSessionHasErrors('duree_jours');
        // une garde plus longue que l'intervalle se chevaucherait elle-même
        $this->actingAs($admin)->post(route('gardes.generer'), $base + ['intervalle_semaines' => 1, 'duree_jours' => 8])->assertSessionHasErrors('duree_jours');
        $this->assertSame(0, Garde::count());
    }

    public function test_le_journal_garde_la_frequence_choisie(): void
    {
        $this->actingAs($this->admin())->post(route('gardes.generer'), ['debut' => '2027-01-04', 'nombre' => 1, 'intervalle_semaines' => 4, 'duree_jours' => 5]);

        $ligne = JournalAction::where('action', 'gardes.generees')->firstOrFail();
        $this->assertSame(4, $ligne->details['intervalle_semaines']);
        $this->assertSame(5, $ligne->details['duree_jours']);
    }
}
