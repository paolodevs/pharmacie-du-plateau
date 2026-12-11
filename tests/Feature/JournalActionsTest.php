<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JournalActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_purge_supprime_les_entrees_anciennes_et_conserve_les_recentes(): void
    {
        config(['pharmacie.journal_conservation_mois' => 12]);
        $ancienne = JournalAction::create(['action' => 'connexion']);
        $ancienne->forceFill(['created_at' => now()->subMonths(13)])->save();
        $recente = JournalAction::create(['action' => 'connexion']);
        $recente->forceFill(['created_at' => now()->subMonths(11)])->save();

        Artisan::call('journal:purger');

        $this->assertDatabaseMissing('journal_actions', ['id' => $ancienne->id]);
        $this->assertDatabaseHas('journal_actions', ['id' => $recente->id]);
    }

    public function test_la_migration_nettoie_les_adresses_e_mail_du_journal(): void
    {
        $id = DB::table('journal_actions')->insertGetId([
            'user_id' => null,
            'auteur' => 'Marie Vendeuse (marie@example.com)',
            'action' => 'compte.supprime',
            'cible_type' => 'User',
            'cible_id' => 12,
            'details' => json_encode([
                'nom' => 'Marie Vendeuse',
                'role' => 'employe',
            ]),
            'ip' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $idDetails = DB::table('journal_actions')->insertGetId([
            'user_id' => null,
            'auteur' => 'Administratrice',
            'action' => 'connexion',
            'cible_type' => null,
            'cible_id' => null,
            'details' => json_encode(['email' => 'admin@example.com', 'source' => 'test']),
            'ip' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_11_100000_nettoyer_emails_du_journal.php');
        $migration->up();

        $action = JournalAction::findOrFail($id);
        $this->assertSame('Marie Vendeuse', $action->auteur);
        $this->assertSame(['nom' => 'Marie Vendeuse', 'role' => 'employe'], $action->details);
        $this->assertSame(['source' => 'test'], JournalAction::findOrFail($idDetails)->details);

        $migration->down();

        $this->assertSame('Marie Vendeuse', $action->fresh()->auteur);
    }
}
