<?php

namespace Tests\Feature;

use App\Models\Garde;
use App\Models\Horaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HorairesGardesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function semaineType(): array
    {
        $jours = [];
        foreach (range(1, 6) as $j) {
            $jours[$j] = ['ouvert' => '1', 'ouverture' => '08:00', 'fermeture' => '22:00'];
        }
        $jours[7] = ['ouvert' => '0', 'ouverture' => '', 'fermeture' => ''];

        return $jours;
    }

    private function enregistrerSemaineType(): void
    {
        foreach (range(1, 6) as $jour) {
            Horaire::create([
                'jour' => $jour,
                'ouvert' => true,
                'ouverture' => '08:00',
                'fermeture' => '22:00',
            ]);
        }

        Horaire::create(['jour' => 7, 'ouvert' => false]);
    }

    public function test_l_admin_cree_une_garde_et_l_action_est_journalisee(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('gardes.store'), ['debut' => '2027-01-04', 'fin' => '2027-01-10', 'note' => 'Test'])
            ->assertSessionHas('status');

        $this->assertDatabaseCount('gardes', 1);
        $this->assertDatabaseHas('journal_actions', ['action' => 'garde.creee', 'user_id' => $admin->id]);
    }

    public function test_une_garde_qui_chevauche_une_autre_est_refusee(): void
    {
        Garde::create(['debut' => '2027-01-04', 'fin' => '2027-01-10']);

        $this->actingAs($this->admin())
            ->post(route('gardes.store'), ['debut' => '2027-01-08', 'fin' => '2027-01-14'])
            ->assertSessionHasErrors('debut');

        $this->assertDatabaseCount('gardes', 1);
    }

    public function test_on_peut_modifier_une_garde_sans_la_confondre_avec_elle_meme(): void
    {
        $garde = Garde::create(['debut' => '2027-01-04', 'fin' => '2027-01-10']);

        $this->actingAs($this->admin())
            ->put(route('gardes.update', $garde), ['debut' => '2027-01-04', 'fin' => '2027-01-11'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2027-01-11', $garde->fresh()->fin->format('Y-m-d'));
    }

    public function test_la_generation_ignore_les_periodes_deja_prises(): void
    {
        Garde::create(['debut' => '2027-01-04', 'fin' => '2027-01-10']);

        $this->actingAs($this->admin())
            ->post(route('gardes.generer'), ['debut' => '2027-01-04', 'nombre' => 3]);

        // la première période existe déjà : 2 nouvelles gardes seulement (3 semaines d'écart)
        $this->assertDatabaseCount('gardes', 3);
    }

    public function test_la_generation_utilise_l_intervalle_et_la_duree_personnalises(): void
    {
        $this->actingAs($this->admin())
            ->post(route('gardes.generer'), [
                'debut' => '2027-01-04',
                'nombre' => 3,
                'intervalle_semaines' => 2,
                'duree_jours' => 4,
            ])
            ->assertSessionHas('status', '3 garde(s) créée(s).');

        $periodes = Garde::query()
            ->orderBy('debut')
            ->get()
            ->map(static fn (Garde $garde): array => [
                $garde->debut->format('Y-m-d'),
                $garde->fin->format('Y-m-d'),
            ])
            ->all();

        $this->assertSame([
            ['2027-01-04', '2027-01-07'],
            ['2027-01-18', '2027-01-21'],
            ['2027-02-01', '2027-02-04'],
        ], $periodes);
    }

    public function test_l_admin_modifie_les_horaires(): void
    {
        $this->actingAs($this->admin())
            ->put(route('horaires.update'), ['horaires' => $this->semaineType()])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('horaires', 7);
        $this->assertSame(1, Horaire::where('jour', 1)->where('ouvert', true)->count());
        $this->assertSame(0, (int) Horaire::where('jour', 7)->value('ouvert'));
        $this->assertDatabaseHas('journal_actions', ['action' => 'horaires.modifies']);
    }

    public function test_une_fermeture_avant_l_ouverture_est_refusee(): void
    {
        $semaine = $this->semaineType();
        $semaine[3] = ['ouvert' => '1', 'ouverture' => '20:00', 'fermeture' => '08:00'];

        $this->actingAs($this->admin())
            ->put(route('horaires.update'), ['horaires' => $semaine])
            ->assertSessionHasErrors('horaires.3');

        $this->assertDatabaseCount('horaires', 0);
    }

    public function test_un_employe_ne_peut_pas_modifier_les_horaires(): void
    {
        $this->actingAs(User::factory()->employe()->create())
            ->put(route('horaires.update'), ['horaires' => $this->semaineType()])
            ->assertForbidden();
    }

    public function test_le_journal_affiche_les_actions_a_l_admin(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('gardes.store'), ['debut' => '2027-01-04', 'fin' => '2027-01-10']);

        $this->actingAs($admin)->get(route('journal-actions'))
            ->assertOk()
            ->assertSee('Garde créée');
    }

    public function test_la_page_publique_des_horaires_reste_accessible_a_tous(): void
    {
        $this->get('/horaires')->assertOk();
    }

    public function test_le_resume_regroupe_les_jours_consecutifs_aux_memes_heures(): void
    {
        $this->enregistrerSemaineType();

        $this->assertSame('Lun–Sam : 8 h – 22 h · Dim : fermé', Horaire::resume());
    }

    public function test_le_pied_de_page_reflete_les_horaires_enregistres(): void
    {
        $this->enregistrerSemaineType();
        $this->get(route('home'))->assertOk()->assertSee('Lun–Sam : 8 h – 22 h · Dim : fermé');

        Horaire::where('jour', 2)->firstOrFail()->update(['ouverture' => '09:00']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Lun : 8 h – 22 h · Mar : 9 h – 22 h · Mer–Sam : 8 h – 22 h · Dim : fermé');
    }

    public function test_le_resume_indique_les_horaires_a_venir_si_la_table_est_vide(): void
    {
        $this->assertSame('Horaires à venir', Horaire::resume());
        $this->get(route('home'))->assertOk()->assertSee('Horaires à venir');
    }

    public function test_l_accueil_affiche_une_garde_en_cours(): void
    {
        $aujourdhui = today();
        $debut = $aujourdhui->copy()->subDay();
        $fin = $aujourdhui->copy()->addDay();
        Garde::create(['debut' => $debut, 'fin' => $fin]);

        $attendu = 'Garde en cours : du '.$debut->locale('fr')->isoFormat('D MMMM YYYY')
            .' au '.$fin->locale('fr')->isoFormat('D MMMM YYYY');

        $this->get(route('home'))->assertOk()->assertSee($attendu);
    }

    public function test_l_accueil_affiche_la_prochaine_garde_a_venir_et_ignore_les_gardes_expirees(): void
    {
        $aujourdhui = today();
        Garde::create([
            'debut' => $aujourdhui->copy()->subDays(10),
            'fin' => $aujourdhui->copy()->subDays(4),
        ]);
        $debut = $aujourdhui->copy()->addDays(3);
        $fin = $aujourdhui->copy()->addDays(9);
        Garde::create(['debut' => $debut, 'fin' => $fin]);

        $attendu = 'Prochaine garde : du '.$debut->locale('fr')->isoFormat('D MMMM YYYY')
            .' au '.$fin->locale('fr')->isoFormat('D MMMM YYYY');

        $this->get(route('home'))->assertOk()->assertSee($attendu);
    }

    public function test_l_accueil_indique_quand_aucune_garde_n_est_enregistree(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Aucune garde programmée');
    }
}
