<?php

namespace App\Console\Commands;

use App\Support\Essai\GardeBaseEssai;
use App\Support\Essai\NettoyeurEssai;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use RuntimeException;

class NettoyerEssai extends Command
{
    protected $signature = 'essai:nettoyer {--confirmer= : Saisir exactement NETTOYER suivi de l’identifiant du lot}';

    protected $description = 'Prévisualise puis supprime uniquement les données rattachées à un lot d’essai local.';

    public function handle(GardeBaseEssai $garde, NettoyeurEssai $nettoyeur): int
    {
        try {
            $empreinte = $garde->empreinteAutorisee();
            $lot = $nettoyeur->lotActif($empreinte);
            $apercu = $nettoyeur->apercu($lot);
        } catch (QueryException|RuntimeException $exception) {
            $this->error($exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'La base n’a pas pu être inspectée; aucune action de nettoyage n’a été engagée.');

            return self::FAILURE;
        }

        $this->warn('Aucune donnée ne sera supprimée avant une confirmation exacte.');
        $this->line('Lot : '.$lot->id);
        $this->table(
            ['Donnée / opération', 'Nombre'],
            collect($apercu)->map(fn (int $nombre, string $type): array => [$type, $nombre])->values()->all()
        );

        $confirmationAttendue = 'NETTOYER '.$lot->id;
        $confirmation = (string) $this->option('confirmer');

        if ($confirmation === '' && $this->input->isInteractive()) {
            $confirmation = (string) $this->ask('Pour confirmer, tapez exactement : '.$confirmationAttendue);
        }

        if (! hash_equals($confirmationAttendue, $confirmation)) {
            $this->error('Confirmation absente ou incorrecte; aucune ligne n’a été supprimée.');

            return self::FAILURE;
        }

        try {
            $resultat = $nettoyeur->nettoyer($lot);
        } catch (QueryException|RuntimeException $exception) {
            $this->error($exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Le nettoyage n’a pas pu aboutir; vérifiez le rapport local avant toute nouvelle action.');

            return self::FAILURE;
        }

        $this->info('Nettoyage terminé. Lignes supprimées : '.$resultat['lignes_supprimees'].'.');
        $this->info('Lignes restaurées : '.$resultat['lignes_restaurees'].'. Fichiers supprimés : '.$resultat['fichiers_supprimes'].'.');
        $this->line('Rapport local : '.$resultat['rapport']);

        return self::SUCCESS;
    }
}
