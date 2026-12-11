<?php

namespace App\Console\Commands;

use App\Models\JournalAction;
use Illuminate\Console\Command;

class PurgerJournal extends Command
{
    protected $signature = 'journal:purger';

    protected $description = 'Supprime les anciennes entrées du journal selon la durée de conservation configurée.';

    public function handle(): int
    {
        $mois = max(1, (int) config('pharmacie.journal_conservation_mois', 12));
        $supprimees = JournalAction::query()
            ->where('created_at', '<', now()->subMonths($mois))
            ->delete();

        $this->info("Entrées de journal supprimées : {$supprimees}");

        return self::SUCCESS;
    }
}
