<?php

namespace Tests\Feature;

use App\Models\Demande;
use App\Models\LotEssai;
use App\Models\Poste;
use App\Models\TraceEssai;
use App\Models\User;
use App\Support\Essai\GardeBaseEssai;
use App\Support\Essai\NettoyeurEssai;
use App\Support\Permissions;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class EssaiPreparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_creation_refuse_l_environnement_de_test_sans_ecrire_de_donnees(): void
    {
        $this->artisan('essai:comptes')->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('essai_lots', 0);
        $this->assertDatabaseCount('essai_traces', 0);
    }

    public function test_la_configuration_refuse_sqlite_meme_en_environnement_local(): void
    {
        $this->app->instance('env', 'local');
        config(['database.default' => 'sqlite']);

        $this->assertFalse(app(GardeBaseEssai::class)->configurationCible());
        $this->artisan('essai:comptes')->assertExitCode(1);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_la_configuration_refuse_un_hote_mysql_distant_sans_s_y_connecter(): void
    {
        $this->app->instance('env', 'local');
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.driver' => 'mysql',
            'database.connections.mysql.database' => 'pharmacie_du_plateau_essai',
            'database.connections.mysql.host' => 'mysql.example.test',
            'database.connections.mysql.url' => null,
            'database.connections.mysql.unix_socket' => '',
        ]);

        $this->assertFalse(app(GardeBaseEssai::class)->configurationCible());
        $this->artisan('essai:comptes')->assertExitCode(1);

        config(['database.default' => 'sqlite']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_la_creation_refuse_une_base_qui_contient_deja_un_compte(): void
    {
        $client = User::factory()->create(['email' => 'client@pharmacie-du-plateau.test']);
        $this->mock(GardeBaseEssai::class)
            ->shouldReceive('empreinteAutorisee')
            ->once()
            ->andReturn(str_repeat('a', 64));

        $this->artisan('essai:comptes')->assertExitCode(1);

        $this->assertDatabaseHas('users', ['id' => $client->id]);
        $this->assertDatabaseCount('essai_lots', 0);
    }

    public function test_la_commande_cree_quatre_comptes_fictifs_avec_mots_de_passe_haches_et_traces(): void
    {
        $postePharmacienne = Poste::create([
            'nom' => 'Pharmacienne titulaire',
            'direction' => true,
            'permissions' => Permissions::cles(),
        ]);
        $posteDirection = Poste::create([
            'nom' => 'Responsable du personnel',
            'direction' => true,
            'permissions' => ['demandes.repondre', 'horaires.gerer'],
        ]);
        $empreinte = str_repeat('b', 64);
        config([
            'database.default' => 'sqlite',
            'essai.connection' => 'sqlite',
        ]);
        $this->mock(GardeBaseEssai::class)
            ->shouldReceive('configurationCible')
            ->andReturn(true)
            ->shouldReceive('empreinteAutorisee')
            ->andReturn($empreinte);

        $this->assertSame(0, Artisan::call('essai:comptes'));

        $utilisateurs = User::query()->orderBy('email')->get();
        $this->assertCount(4, $utilisateurs);
        $this->assertSame(['admin', 'client', 'employe', 'employe'], $utilisateurs->pluck('role')->sort()->values()->all());
        $this->assertTrue($utilisateurs->every(fn (User $user): bool => $user->doit_changer_mot_de_passe));
        $this->assertSame($postePharmacienne->id, User::where('email', 'pharmacienne@pharmacie-du-plateau.test')->value('poste_id'));
        $this->assertSame($posteDirection->id, User::where('email', 'direction@pharmacie-du-plateau.test')->value('poste_id'));
        $this->assertDatabaseCount('essai_lots', 1);
        $this->assertSame(4, TraceEssai::where('table_cible', 'users')->where('operation', 'creee')->count());

        $client = User::where('email', 'client@pharmacie-du-plateau.test')->firstOrFail();
        $sortie = Artisan::output();
        preg_match('/client@pharmacie-du-plateau\\.test\\s*\\|\\s*([A-Za-z0-9]+)/', $sortie, $correspondance);

        $this->assertNotSame('', $correspondance[1] ?? '');
        $this->assertTrue(Hash::check($correspondance[1], $client->password));
    }

    public function test_les_comptes_crees_hors_du_mode_local_ne_sont_pas_marques_comme_donnees_d_essai(): void
    {
        User::factory()->create(['email' => 'factice@pharmacie-du-plateau.test']);

        $this->assertDatabaseCount('essai_lots', 0);
        $this->assertDatabaseCount('essai_traces', 0);
    }

    public function test_le_middleware_isole_les_transports_et_refuse_une_adresse_reelle_sans_lot_actif(): void
    {
        config([
            'essai.connection' => 'sqlite',
            'database.default' => 'sqlite',
            'mail.default' => 'smtp',
            'queue.default' => 'database',
            'cache.default' => 'database',
            'session.driver' => 'database',
        ]);
        $this->mock(GardeBaseEssai::class)
            ->shouldReceive('configurationCible')
            ->andReturn(true)
            ->shouldReceive('empreinteAutorisee')
            ->andReturn(str_repeat('c', 64));

        $this->post(route('register.store'), [
            'name' => 'Compte réel refusé',
            'email' => 'personne@example.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'accepte_conditions' => '1',
        ])->assertStatus(302);

        $this->assertSame('array', config('mail.default'));
        $this->assertSame('sync', config('queue.default'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('cookie', config('session.driver'));
        $this->assertDatabaseMissing('users', ['email' => 'personne@example.com']);
    }

    public function test_le_middleware_refuse_les_requetes_pendant_le_nettoyage_du_lot(): void
    {
        $empreinte = str_repeat('d', 64);
        config(['essai.connection' => 'sqlite', 'database.default' => 'sqlite']);
        LotEssai::query()->create([
            'id' => (string) Str::uuid(),
            'empreinte_base' => $empreinte,
            'etat' => 'nettoyage',
            'cree_le' => now(),
        ]);
        $this->mock(GardeBaseEssai::class)
            ->shouldReceive('configurationCible')
            ->andReturn(true)
            ->shouldReceive('empreinteAutorisee')
            ->andReturn($empreinte);

        $this->get(route('login'))->assertStatus(503);
    }

    public function test_les_creations_eloquent_sont_bloquees_pendant_le_nettoyage(): void
    {
        $empreinte = str_repeat('a', 64);
        config(['database.default' => 'sqlite', 'essai.connection' => 'sqlite']);
        LotEssai::query()->create([
            'id' => (string) Str::uuid(),
            'empreinte_base' => $empreinte,
            'etat' => 'nettoyage',
            'cree_le' => now(),
        ]);
        $this->mock(GardeBaseEssai::class)
            ->shouldReceive('configurationCible')
            ->andReturn(true)
            ->shouldReceive('empreinteAutorisee')
            ->andReturn($empreinte);

        try {
            Poste::create(['nom' => 'Création pendant nettoyage', 'permissions' => []]);
            $this->fail('Une écriture Eloquent ne doit pas passer pendant le nettoyage.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('écritures sont suspendues', $exception->getMessage());
        }

        $this->assertDatabaseMissing('postes', ['nom' => 'Création pendant nettoyage']);
    }

    public function test_le_nettoyage_supprime_d_abord_les_donnees_puis_le_fichier_et_reprend_un_echec_fichier(): void
    {
        $empreinte = str_repeat('e', 64);
        $lot = $this->lotEssai($empreinte);
        $client = User::factory()->create(['email' => 'client@pharmacie-du-plateau.test']);
        Storage::fake('local');
        Storage::disk('local')->put('ordonnances/fichier-test.pdf', 'fichier fictif');
        $demande = Demande::create([
            'user_id' => $client->id,
            'type' => 'ordonnance',
            'message' => 'MARQUEUR-PRIVE',
            'ordonnance_chemin' => 'ordonnances/fichier-test.pdf',
            'ordonnance_mime' => 'application/pdf',
        ]);
        $this->traceCree($lot, 'users', $client->id);
        $this->traceCree($lot, 'demandes', $demande->id, ['ordonnances/fichier-test.pdf']);
        $this->mock(GardeBaseEssai::class)
            ->shouldReceive('empreinteAutorisee')
            ->andReturn($empreinte);

        $rapport = $this->repertoireRapportsTest();
        config(['essai.report_directory' => $rapport]);
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('exists')->once()->with('ordonnances/fichier-test.pdf')->andReturnTrue();
        $disk->shouldReceive('delete')->once()->with('ordonnances/fichier-test.pdf')->andReturnFalse();
        Storage::shouldReceive('disk')->once()->with('local')->andReturn($disk);

        try {
            try {
                app(NettoyeurEssai::class)->nettoyer($lot);
                $this->fail('Le nettoyage devait signaler le fichier non supprimé.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('relancez la commande', $exception->getMessage());
            }

            $this->assertDatabaseMissing('users', ['id' => $client->id]);
            $this->assertDatabaseMissing('demandes', ['id' => $demande->id]);
            $this->assertDatabaseHas('essai_lots', ['id' => $lot->id, 'etat' => 'nettoyage_fichiers']);
            $this->assertDatabaseHas('essai_traces', ['lot_id' => $lot->id]);

            $diskReprise = Mockery::mock(FilesystemAdapter::class);
            $diskReprise->shouldReceive('exists')->once()->with('ordonnances/fichier-test.pdf')->andReturnFalse();
            Storage::shouldReceive('disk')->once()->with('local')->andReturn($diskReprise);

            $resultat = app(NettoyeurEssai::class)->nettoyer($lot->fresh());

            $this->assertSame(0, $resultat['fichiers_supprimes']);
            $this->assertDatabaseHas('essai_lots', ['id' => $lot->id, 'etat' => 'nettoye']);
            $this->assertDatabaseMissing('essai_traces', ['lot_id' => $lot->id]);
        } finally {
            File::deleteDirectory($rapport);
        }
    }

    public function test_le_fichier_reste_en_place_si_la_transaction_sql_de_restauration_echoue(): void
    {
        $empreinte = str_repeat('f', 64);
        $lot = $this->lotEssai($empreinte);
        Poste::create(['nom' => 'Nom déjà utilisé', 'permissions' => []]);
        $poste = Poste::create(['nom' => 'Nom temporaire', 'permissions' => []]);
        Storage::fake('local');
        Storage::disk('local')->put('ordonnances/conservation.pdf', 'fichier fictif');
        $this->traceCree($lot, 'postes', $poste->id, ['ordonnances/conservation.pdf']);
        TraceEssai::query()->where('lot_id', $lot->id)->where('table_cible', 'postes')
            ->update([
                'operation' => 'modifiee',
                'instantane' => [
                    'id' => $poste->id,
                    'nom' => 'Nom déjà utilisé',
                    'direction' => false,
                    'permissions' => '[]',
                    'created_at' => $poste->created_at->toDateTimeString(),
                    'updated_at' => $poste->updated_at->toDateTimeString(),
                ],
            ]);
        $this->mock(GardeBaseEssai::class)
            ->shouldReceive('empreinteAutorisee')
            ->andReturn($empreinte);

        $rapport = $this->repertoireRapportsTest();
        config(['essai.report_directory' => $rapport]);

        try {
            try {
                app(NettoyeurEssai::class)->nettoyer($lot);
                $this->fail('La contrainte unique devait faire échouer la restauration.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('transaction de nettoyage a échoué', $exception->getMessage());
            }

            $this->assertSame('Nom temporaire', $poste->fresh()->nom);
            $this->assertTrue(Storage::disk('local')->exists('ordonnances/conservation.pdf'));
            $this->assertDatabaseHas('essai_lots', ['id' => $lot->id, 'etat' => 'nettoyage']);
            $this->assertDatabaseHas('essai_traces', ['lot_id' => $lot->id]);
        } finally {
            File::deleteDirectory($rapport);
        }
    }

    private function lotEssai(string $empreinte): LotEssai
    {
        config(['database.default' => 'sqlite', 'essai.connection' => 'sqlite']);

        return LotEssai::query()->create([
            'id' => (string) Str::uuid(),
            'empreinte_base' => $empreinte,
            'etat' => 'actif',
            'cree_le' => now(),
        ]);
    }

    private function traceCree(LotEssai $lot, string $table, int $id, array $fichiers = []): TraceEssai
    {
        return TraceEssai::query()->create([
            'lot_id' => $lot->id,
            'table_cible' => $table,
            'identifiant_cible' => (string) $id,
            'operation' => 'creee',
            'fichiers' => $fichiers,
            'cree_le' => now(),
        ]);
    }

    private function repertoireRapportsTest(): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'pharmacie-essai-'.Str::uuid();
    }
}
