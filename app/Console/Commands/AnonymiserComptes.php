<?php

namespace App\Console\Commands;

use App\Models\ComptesArchive;
use Illuminate\Console\Command;

class AnonymiserComptes extends Command
{
    protected $signature = 'comptes:anonymiser';

    protected $description = 'Efface le nom et l’e-mail des comptes supprimés dont la durée de conservation est dépassée';

    public function handle(): int
    {
        $nombre = ComptesArchive::query()
            ->whereNull('anonymise_le')
            ->where('conserver_jusqu_au', '<=', now())
            ->update(['nom' => null, 'email' => null, 'anonymise_le' => now()]);

        $this->info($nombre.' compte(s) archivé(s) anonymisé(s).');

        return self::SUCCESS;
    }
}
