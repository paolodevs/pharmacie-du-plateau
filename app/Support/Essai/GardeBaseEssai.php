<?php

namespace App\Support\Essai;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDOException;
use RuntimeException;

class GardeBaseEssai
{
    private const HOTES_LOCAUX = ['127.0.0.1', '::1'];

    public function configurationCible(): bool
    {
        $nomConnexion = config('database.default');
        $connexion = config("database.connections.$nomConnexion");

        return app()->environment('local')
            && $nomConnexion === config('essai.connection')
            && is_array($connexion)
            && ($connexion['driver'] ?? null) === 'mysql'
            && ($connexion['database'] ?? null) === config('essai.database')
            && in_array(strtolower((string) ($connexion['host'] ?? '')), self::HOTES_LOCAUX, true)
            && empty($connexion['url'])
            && empty($connexion['unix_socket']);
    }

    public function empreinteAutorisee(): string
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Les commandes d’essai sont réservées à l’environnement local.');
        }

        if (! $this->configurationCible()) {
            throw new RuntimeException('La connexion ne correspond pas à la base MySQL locale autorisée.');
        }

        try {
            $connexion = DB::connection(config('essai.connection'));
            $serveur = $connexion->selectOne(
                'SELECT DATABASE() AS nom_base, @@hostname AS nom_serveur, @@port AS port_serveur'
            );
            $statutConnexion = (string) $connexion->getPdo()->getAttribute(\PDO::ATTR_CONNECTION_STATUS);
        } catch (QueryException|PDOException $exception) {
            throw new RuntimeException('L’identité du serveur MySQL local n’a pas pu être vérifiée.', previous: $exception);
        }

        $nomHotePhp = gethostname();
        $nomHoteMysql = (string) ($serveur->nom_serveur ?? '');
        $nomHoteConnexion = trim(explode(' via ', $statutConnexion, 2)[0]);
        $portConfigure = (int) config('database.connections.'.config('essai.connection').'.port');

        if (
            ($serveur->nom_base ?? null) !== config('essai.database')
            || $nomHotePhp === false
            || strtolower(rtrim($nomHoteMysql, '.')) !== strtolower(rtrim($nomHotePhp, '.'))
            || ! in_array($nomHoteConnexion, self::HOTES_LOCAUX, true)
            || (int) ($serveur->port_serveur ?? 0) !== $portConfigure
        ) {
            throw new RuntimeException('L’identité de la base MySQL ne peut pas être certifiée comme locale.');
        }

        return hash('sha256', implode('|', [
            config('essai.connection'),
            $serveur->nom_base,
            strtolower($nomHoteMysql),
            $nomHoteConnexion,
            (string) $serveur->port_serveur,
        ]));
    }
}
