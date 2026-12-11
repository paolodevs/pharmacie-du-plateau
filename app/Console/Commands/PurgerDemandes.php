<?php

namespace App\Console\Commands;

use App\Models\Demande;
use Illuminate\Console\Command;

class PurgerDemandes extends Command
{
    protected $signature = 'demandes:purger';

    protected $description = 'Supprime les ordonnances jamais traitées après le délai prévu, et les anciennes demandes traitées.';

    public function handle(): int
    {
        $jours = max(1, (int) config('pharmacie.ordonnance_jours'));
        $mois = max(1, (int) config('pharmacie.demandes_conservation_mois'));

        $ordonnances = 0;
        Demande::whereNotNull('ordonnance_chemin')
            ->where('created_at', '<', now()->subDays($jours))
            ->get()
            ->each(function (Demande $demande) use (&$ordonnances) {
                if ($demande->supprimerOrdonnance()) {
                    $ordonnances++;
                }
            });

        $anciennes = Demande::where('statut', 'traitee')->where('traitee_le', '<', now()->subMonths($mois))->delete();

        $this->info("Ordonnances supprimées : {$ordonnances} · demandes anciennes supprimées : {$anciennes}");

        return self::SUCCESS;
    }
}
