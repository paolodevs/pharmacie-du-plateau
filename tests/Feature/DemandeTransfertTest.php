<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Models\DemandeTransfert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DemandeTransfertTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_responsable_transfere_sans_changer_le_statut_et_le_motif_est_echappe(): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre'], 'Responsable initial');
        $nouveauResponsable = $this->employe(['demandes.repondre'], 'Nouveau responsable');
        $demande = $this->demande($client, $responsable);
        $motif = '<script>alert(1)</script>';

        $this->actingAs($responsable)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $nouveauResponsable->id,
            'motif' => $motif,
        ])->assertRedirect(route('file-pro'))->assertSessionHasNoErrors();

        $demande->refresh();
        $this->assertSame('en_cours', $demande->statut);
        $this->assertSame($nouveauResponsable->id, $demande->prise_par_id);
        $this->assertDatabaseHas('demande_transferts', [
            'demande_id' => $demande->id,
            'ancien_responsable_user_id' => $responsable->id,
            'ancien_responsable_nom' => 'Responsable initial',
            'nouveau_responsable_user_id' => $nouveauResponsable->id,
            'nouveau_responsable_nom' => 'Nouveau responsable',
            'acteur_user_id' => $responsable->id,
            'motif' => $motif,
        ]);
        $this->assertDatabaseHas('journal_actions', [
            'action' => 'demande.transferee',
            'cible_id' => $demande->id,
        ]);

        $this->actingAs($nouveauResponsable)->get(route('demandes.show', $demande))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee($motif, false)
            ->assertSee('Historique des transferts');
        $this->actingAs($nouveauResponsable)->getJson(route('demandes.alertes'))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('demandes.0.id', $demande->id)
            ->assertJsonPath('demandes.0.type', 'Disponibilité d’un produit');
    }

    public function test_l_administratrice_peut_transferer_une_demande_en_cours(): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre'], 'Responsable');
        $nouveauResponsable = $this->employe(['demandes.repondre'], 'Collègue');
        $administratrice = User::factory()->admin()->create();
        $demande = $this->demande($client, $responsable);

        $this->actingAs($administratrice)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $nouveauResponsable->id,
        ])->assertRedirect(route('file-pro'))->assertSessionHasNoErrors();

        $this->assertSame($nouveauResponsable->id, $demande->fresh()->prise_par_id);
        $this->assertSame(1, DemandeTransfert::where('demande_id', $demande->id)->count());
    }

    public function test_le_transfert_est_refuse_a_un_employe_non_responsable(): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre']);
        $autreEmploye = $this->employe(['demandes.repondre']);
        $destinataire = $this->employe(['demandes.repondre']);
        $demande = $this->demande($client, $responsable);

        $this->actingAs($autreEmploye)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $destinataire->id,
        ])->assertSessionHasErrors('demande');

        $this->assertSame($responsable->id, $demande->fresh()->prise_par_id);
        $this->assertDatabaseCount('demande_transferts', 0);
    }

    public static function nonEligibleTargets(): array
    {
        return [
            'inactive employee' => ['inactive'],
            'employee without permission' => ['permission'],
            'client account' => ['client'],
            'administrator account' => ['admin'],
        ];
    }

    #[DataProvider('nonEligibleTargets')]
    public function test_le_transfert_refuse_un_destinataire_non_eligible(string $type): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre']);
        $demande = $this->demande($client, $responsable);

        $destinataire = match ($type) {
            'inactive' => $this->employe(['demandes.repondre'], 'Inactif', false),
            'permission' => $this->employe([]),
            'client' => User::factory()->create(),
            'admin' => User::factory()->admin()->create(),
        };

        $this->actingAs($responsable)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $destinataire->id,
        ])->assertSessionHasErrors('nouveau_responsable_id');

        $this->assertSame($responsable->id, $demande->fresh()->prise_par_id);
        $this->assertDatabaseCount('demande_transferts', 0);
    }

    public function test_un_employe_ne_peut_pas_se_transferer_lui_meme(): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre']);
        $demande = $this->demande($client, $responsable);

        $this->actingAs($responsable)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $responsable->id,
        ])->assertSessionHasErrors('nouveau_responsable_id');

        $this->assertSame($responsable->id, $demande->fresh()->prise_par_id);
        $this->assertDatabaseCount('demande_transferts', 0);
    }

    public function test_le_transfert_valide_la_presence_du_destinataire_et_la_longueur_du_motif(): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre']);
        $demande = $this->demande($client, $responsable);

        $this->actingAs($responsable)->post(route('demandes.transfert', $demande), [
            'motif' => str_repeat('x', 501),
        ])->assertSessionHasErrors(['nouveau_responsable_id', 'motif']);

        $this->assertSame($responsable->id, $demande->fresh()->prise_par_id);
        $this->assertDatabaseCount('demande_transferts', 0);
    }

    public function test_le_transfert_est_refuse_si_la_demande_n_est_pas_en_cours(): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre']);
        $destinataire = $this->employe(['demandes.repondre']);
        $demande = $this->demande($client, $responsable, 'nouvelle');

        $this->actingAs($responsable)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $destinataire->id,
        ])->assertSessionHasErrors('demande');

        $this->assertSame('nouvelle', $demande->fresh()->statut);
        $this->assertSame($responsable->id, $demande->fresh()->prise_par_id);
        $this->assertDatabaseCount('demande_transferts', 0);
    }

    public function test_tous_les_transferts_successifs_sont_conserves(): void
    {
        $client = User::factory()->create();
        $premier = $this->employe(['demandes.repondre'], 'Premier');
        $deuxieme = $this->employe(['demandes.repondre'], 'Deuxième');
        $troisieme = $this->employe(['demandes.repondre'], 'Troisième');
        $demande = $this->demande($client, $premier);

        $this->actingAs($premier)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $deuxieme->id,
        ])->assertRedirect(route('file-pro'));
        $this->actingAs($deuxieme)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $troisieme->id,
        ])->assertRedirect(route('file-pro'));

        $this->assertSame('en_cours', $demande->fresh()->statut);
        $this->assertSame($troisieme->id, $demande->fresh()->prise_par_id);
        $this->assertDatabaseCount('demande_transferts', 2);
        $this->assertDatabaseHas('demande_transferts', [
            'demande_id' => $demande->id,
            'ancien_responsable_nom' => 'Premier',
            'nouveau_responsable_nom' => 'Deuxième',
        ]);
        $this->assertDatabaseHas('demande_transferts', [
            'demande_id' => $demande->id,
            'ancien_responsable_nom' => 'Deuxième',
            'nouveau_responsable_nom' => 'Troisième',
        ]);
    }

    public function test_l_historique_de_transfert_survit_a_la_suppression_ulterieure_de_la_demande(): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre']);
        $nouveauResponsable = $this->employe(['demandes.repondre']);
        $demande = $this->demande($client, $responsable);
        $demandeId = $demande->id;

        $this->actingAs($responsable)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $nouveauResponsable->id,
        ])->assertRedirect(route('file-pro'));
        $this->actingAs($nouveauResponsable)->post(route('demandes.liberer', $demande))
            ->assertRedirect(route('file-pro'));
        $this->actingAs($client)->delete(route('mes-demandes.destroy', $demande))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('demandes', ['id' => $demandeId]);
        $this->assertDatabaseHas('demande_transferts', [
            'demande_id' => $demandeId,
            'nouveau_responsable_user_id' => $nouveauResponsable->id,
        ]);
    }

    public function test_la_permission_repondre_aux_demandes_protege_le_transfert(): void
    {
        $client = User::factory()->create();
        $responsable = $this->employe(['demandes.repondre']);
        $destinataire = $this->employe(['demandes.repondre']);
        $demande = $this->demande($client, $responsable);
        $sansPermission = $this->employe([]);

        $this->actingAs($sansPermission)->post(route('demandes.transfert', $demande), [
            'nouveau_responsable_id' => $destinataire->id,
        ])->assertForbidden();

        $this->assertSame($responsable->id, $demande->fresh()->prise_par_id);
        $this->assertDatabaseCount('demande_transferts', 0);
    }

    private function demande(User $client, User $responsable, string $statut = 'en_cours'): Demande
    {
        $demande = new Demande;
        $demande->forceFill([
            'user_id' => $client->id,
            'type' => 'disponibilite',
            'message' => 'Miel de karité',
            'statut' => $statut,
            'prise_par_id' => $responsable->id,
        ])->save();

        return $demande;
    }

    private function employe(array $permissions, string $name = 'Employé', bool $actif = true): User
    {
        $employe = User::factory()->employe()->create(['name' => $name]);
        $employe->forceFill(['permissions' => $permissions, 'actif' => $actif])->save();

        return $employe;
    }
}
