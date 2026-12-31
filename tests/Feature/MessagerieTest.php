<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NouveauMessageMessagerie;
use App\Notifications\ReponseMessagerieDisponible;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MessagerieTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_un_client_cree_une_conversation_et_avertit_uniquement_le_personnel_autorise(): void
    {
        $client = User::factory()->create();
        $employe = $this->employe(['demandes.repondre']);
        $admin = User::factory()->admin()->create();
        $sansPermission = $this->employe([]);
        $contenu = 'Texte confidentiel qui ne doit pas figurer dans les alertes.';

        $this->actingAs($client)->post(route('messagerie.store'), ['contenu' => $contenu])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame('envoyee', $conversation->statut);
        $this->assertSame($client->id, $conversation->client_id);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'auteur_id' => $client->id,
            'auteur_role' => 'client',
            'contenu' => $contenu,
        ]);
        Notification::assertSentTo($employe, NouveauMessageMessagerie::class);
        Notification::assertSentTo($admin, NouveauMessageMessagerie::class);
        Notification::assertNotSentTo($sansPermission, NouveauMessageMessagerie::class);
        $courriel = (new NouveauMessageMessagerie($conversation->id))->toMail($employe);
        $this->assertStringNotContainsString($contenu, json_encode($courriel->toArray(), JSON_THROW_ON_ERROR));

        $this->actingAs($employe)->getJson(route('messagerie.notifications'))
            ->assertOk()
            ->assertJsonPath('total_messages', 1)
            ->assertDontSee($contenu);
    }

    public function test_un_client_ne_peut_voir_que_ses_conversations_et_un_compte_non_verifie_est_bloque(): void
    {
        $client = User::factory()->create();
        $autreClient = User::factory()->create();
        $conversation = $this->conversation($autreClient);

        $this->actingAs($client)->get(route('messagerie.show', $conversation))->assertNotFound();

        $nonVerifie = User::factory()->unverified()->create();
        $this->actingAs($nonVerifie)->get(route('messagerie'))->assertRedirect(route('verification.notice'));
    }

    public function test_seuls_les_employes_autorises_peuvent_consulter_ou_prendre_une_conversation(): void
    {
        $client = User::factory()->create();
        $conversation = $this->conversation($client);
        $employe = $this->employe(['demandes.repondre']);
        $collegue = $this->employe(['demandes.repondre']);
        $admin = User::factory()->admin()->create();
        $sansPermission = $this->employe([]);

        $this->actingAs($employe)->get(route('messagerie-pro.show', $conversation))->assertOk();
        $this->actingAs($employe)->post(route('messagerie-pro.prendre', $conversation))->assertRedirect();
        $this->assertSame($employe->id, $conversation->fresh()->responsable_id);
        $this->assertSame('en_cours', $conversation->fresh()->statut);

        $this->actingAs($collegue)->get(route('messagerie-pro.show', $conversation))->assertOk();
        $this->actingAs($collegue)->post(route('messagerie-pro.repondre', $conversation), [
            'contenu' => 'Réponse sans être responsable.',
        ])->assertSessionHasErrors('conversation');

        $this->actingAs($admin)->get(route('messagerie-pro.show', $conversation))->assertOk();
        $this->actingAs($admin)->post(route('messagerie-pro.repondre', $conversation), [
            'contenu' => 'Réponse de l’administratrice.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($admin->id, $conversation->fresh()->responsable_id);

        $this->actingAs($sansPermission)->get(route('messagerie-pro'))->assertForbidden();
        $this->actingAs($sansPermission)->post(route('messagerie-pro.prendre', $conversation))->assertForbidden();
    }

    public function test_la_lecture_d_un_employe_ne_marque_pas_le_message_comme_lu_pour_ses_collegues(): void
    {
        $client = User::factory()->create();
        $employeA = $this->employe(['demandes.repondre']);
        $employeB = $this->employe(['demandes.repondre']);
        $conversation = $this->conversation($client);
        $message = $this->message($conversation, $client, 'client', 'Bonjour');

        $this->actingAs($employeA)->get(route('messagerie-pro.show', $conversation))->assertOk();

        $this->assertDatabaseHas('message_reads', [
            'message_id' => $message->id,
            'user_id' => $employeA->id,
        ]);
        $this->assertDatabaseMissing('message_reads', [
            'message_id' => $message->id,
            'user_id' => $employeB->id,
        ]);
        $this->actingAs($employeA)->getJson(route('messagerie.notifications'))
            ->assertJsonPath('total_messages', 0);
        $this->actingAs($employeB)->getJson(route('messagerie.notifications'))
            ->assertJsonPath('total_messages', 1);
    }

    public function test_une_reponse_est_notifiee_sans_apercu_et_la_lecture_met_a_jour_le_statut(): void
    {
        $client = User::factory()->create();
        $employe = $this->employe(['demandes.repondre']);
        $conversation = $this->conversation($client, ['responsable_id' => $employe->id, 'statut' => 'en_cours']);
        $contenu = 'Reponse confidentielle qui ne doit pas figurer dans les alertes.';

        $this->actingAs($employe)->post(route('messagerie-pro.repondre', $conversation), [
            'contenu' => $contenu,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('reponse_disponible', $conversation->fresh()->statut);
        Notification::assertSentTo($client, ReponseMessagerieDisponible::class);
        $courriel = (new ReponseMessagerieDisponible($conversation->id))->toMail($client);
        $this->assertStringNotContainsString($contenu, json_encode($courriel->toArray(), JSON_THROW_ON_ERROR));
        $this->actingAs($client)->getJson(route('messagerie.notifications'))
            ->assertJsonPath('total_messages', 1)
            ->assertDontSee($contenu);

        $this->actingAs($client)->get(route('messagerie.show', $conversation))->assertOk();
        $this->assertSame('en_cours', $conversation->fresh()->statut);
        $dernierMessageId = Message::query()->where('conversation_id', $conversation->id)->latest('id')->value('id');
        $this->assertDatabaseHas('message_reads', [
            'message_id' => $dernierMessageId,
            'user_id' => $client->id,
        ]);
    }

    public function test_une_demande_de_precision_met_la_conversation_en_attente_apres_lecture_puis_le_client_peut_repondre(): void
    {
        $client = User::factory()->create();
        $employe = $this->employe(['demandes.repondre']);
        $conversation = $this->conversation($client, ['responsable_id' => $employe->id, 'statut' => 'en_cours']);

        $this->actingAs($employe)->post(route('messagerie-pro.repondre', $conversation), [
            'contenu' => 'Pouvez-vous préciser ?',
            'demande_precision' => '1',
        ])->assertRedirect();
        $this->actingAs($client)->get(route('messagerie.show', $conversation))->assertOk();
        $this->assertSame('en_attente', $conversation->fresh()->statut);

        $this->actingAs($client)->post(route('messagerie.messages.store', $conversation), [
            'contenu' => 'Voici la précision.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('en_cours', $conversation->fresh()->statut);
    }

    public function test_une_conversation_cloturee_est_terminale_et_conserve_son_auteur_et_sa_date(): void
    {
        $client = User::factory()->create();
        $employe = $this->employe(['demandes.repondre']);
        $conversation = $this->conversation($client);
        $this->message($conversation, $client, 'client', 'Bonjour');

        $this->actingAs($client)->post(route('messagerie.close', $conversation))->assertRedirect();
        $conversation->refresh();
        $this->assertSame('cloturee', $conversation->statut);
        $this->assertSame($client->id, $conversation->fermee_par_id);
        $this->assertSame('client', $conversation->fermee_par_role);
        $this->assertNotNull($conversation->fermee_le);

        $this->actingAs($client)->post(route('messagerie.messages.store', $conversation), [
            'contenu' => 'Ce message doit être refusé.',
        ])->assertSessionHasErrors('conversation');
        $this->actingAs($employe)->post(route('messagerie-pro.prendre', $conversation))
            ->assertSessionHasErrors('conversation');
        $this->actingAs($employe)->post(route('messagerie-pro.repondre', $conversation), [
            'contenu' => 'Une réponse interdite.',
        ])->assertSessionHasErrors('conversation');
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_la_fermeture_du_compte_archive_le_client_sans_supprimer_ses_conversations(): void
    {
        $client = User::factory()->create();
        $conversation = $this->conversation($client);
        $message = $this->message($conversation, $client, 'client', 'Historique à conserver');

        $this->actingAs($client)->delete(route('profil.destroy'), [
            'mot_de_passe_suppression' => 'password',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'client_id' => $client->id,
        ]);
        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'conversation_id' => $conversation->id,
            'contenu' => 'Historique à conserver',
        ]);
        $this->assertNotNull($client->fresh()->supprime_le);
    }

    private function employe(array $permissions): User
    {
        $employe = User::factory()->employe()->create();
        $employe->permissions = $permissions;
        $employe->save();

        return $employe;
    }

    private function conversation(User $client, array $attributes = []): Conversation
    {
        return Conversation::factory()->create(array_merge([
            'client_id' => $client->id,
        ], $attributes));
    }

    private function message(Conversation $conversation, User $auteur, string $role, string $contenu): Message
    {
        return Message::factory()->create([
            'conversation_id' => $conversation->id,
            'auteur_id' => $auteur->id,
            'auteur_role' => $role,
            'contenu' => $contenu,
        ]);
    }
}
