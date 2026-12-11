<?php

namespace App\Support\Essai;

use App\Models\LotEssai;
use App\Models\TraceEssai;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class NettoyeurEssai
{
    private const TABLES_SUPPRIMABLES = [
        'demandes',
        'taches_planning',
        'journal_actions',
        'comptes_archives',
        'publications',
        'produits',
        'gardes',
        'horaires',
        'postes',
        'users',
    ];

    private const TABLES_RESTAURABLES = ['postes', 'horaires', 'gardes', 'produits', 'publications'];

    private const TABLES_SANS_DONNEES_DE_DEPART = [
        'users',
        'demandes',
        'taches_planning',
        'journal_actions',
        'comptes_archives',
    ];

    public function __construct(private GardeBaseEssai $garde) {}

    public function lotActif(string $empreinte): LotEssai
    {
        $this->verifierEmpreinte($empreinte);

        $lots = LotEssai::query()
            ->whereIn('etat', ['actif', 'nettoyage', 'nettoyage_fichiers'])
            ->where('empreinte_base', $empreinte)
            ->limit(2)
            ->get();

        if ($lots->count() !== 1) {
            throw new RuntimeException('Il faut exactement un lot actif ou récupérable correspondant à cette base.');
        }

        return $lots->firstOrFail();
    }

    /**
     * @return array<string, int>
     */
    public function apercu(LotEssai $lot): array
    {
        $this->verifierLot($lot);
        $traces = $lot->traces()->get();
        $this->verifierTraces($traces);
        $this->verifierAucuneDonneeNonTracee($traces);

        return $traces
            ->groupBy(fn (TraceEssai $trace): string => $trace->table_cible.' · '.$trace->operation)
            ->map(fn (Collection $groupe): int => $groupe->count())
            ->all();
    }

    /**
     * @return array{rapport: string, lignes_supprimees: int, lignes_restaurees: int, fichiers_supprimes: int}
     */
    public function nettoyer(LotEssai $lot): array
    {
        $this->verifierLot($lot);
        $etatInitial = $this->verrouillerEtBloquerLeLot($lot);

        try {
            $traces = $lot->traces()->get();
            $this->verifierTraces($traces);
            $this->verifierAucuneDonneeNonTracee($traces);
            $fichiers = $this->fichiersASupprimer($traces);
        } catch (QueryException|RuntimeException $exception) {
            if ($etatInitial === 'actif') {
                $this->retablirLotActif($lot);
            }

            throw $exception;
        }

        $fichiersSupprimes = 0;
        $echecsFichiers = [];

        try {
            $resultat = DB::connection(config('essai.connection'))->transaction(function () use ($lot, $traces): array {
                $lotVerrouille = LotEssai::query()
                    ->whereKey($lot->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($lotVerrouille->etat, ['nettoyage', 'nettoyage_fichiers'], true)) {
                    throw new RuntimeException('Le lot a changé d’état; nettoyage annulé.');
                }

                $lignesSupprimees = 0;
                $lignesRestaurees = 0;
                $courriels = $this->courrielsFictifs($traces);
                $identifiantsUtilisateurs = $traces
                    ->where('table_cible', 'users')
                    ->pluck('identifiant_cible')
                    ->all();

                if ($courriels !== [] && Schema::hasTable('password_reset_tokens')) {
                    $lignesSupprimees += DB::table('password_reset_tokens')->whereIn('email', $courriels)->delete();
                }

                if ($identifiantsUtilisateurs !== [] && Schema::hasTable('sessions')) {
                    $lignesSupprimees += DB::table('sessions')->whereIn('user_id', $identifiantsUtilisateurs)->delete();
                }

                foreach (self::TABLES_SUPPRIMABLES as $table) {
                    foreach ($traces->where('table_cible', $table)->where('operation', 'creee') as $trace) {
                        $lignesSupprimees += DB::table($table)
                            ->where('id', $trace->identifiant_cible)
                            ->delete();
                    }
                }

                foreach (self::TABLES_RESTAURABLES as $table) {
                    foreach ($traces->where('table_cible', $table)->whereIn('operation', ['modifiee', 'supprimee']) as $trace) {
                        $instantane = $trace->instantane;

                        if (! is_array($instantane) || ! isset($instantane['id'])) {
                            throw new RuntimeException('Un instantané nécessaire à la restauration est absent; nettoyage annulé.');
                        }

                        $existe = DB::table($table)->where('id', $trace->identifiant_cible)->exists();

                        if ($existe) {
                            DB::table($table)
                                ->where('id', $trace->identifiant_cible)
                                ->update(collect($instantane)->except('id')->all());
                        } else {
                            DB::table($table)->insert($instantane);
                        }

                        $lignesRestaurees++;
                    }
                }

                $lotVerrouille->forceFill(['etat' => 'nettoyage_fichiers'])->save();

                return [
                    'lignes_supprimees' => $lignesSupprimees,
                    'lignes_restaurees' => $lignesRestaurees,
                    'fichiers_supprimes' => 0,
                ];
            });
        } catch (QueryException $exception) {
            $this->ecrireRapport($lot, 'incomplet-base', [
                'fichiers_supprimes' => 0,
                'lignes_supprimees' => 0,
                'lignes_restaurees' => 0,
            ]);

            throw new RuntimeException('La transaction de nettoyage a échoué; les changements de base ont été annulés.', previous: $exception);
        } catch (RuntimeException $exception) {
            $this->ecrireRapport($lot, 'incomplet-base', [
                'fichiers_supprimes' => 0,
                'lignes_supprimees' => 0,
                'lignes_restaurees' => 0,
            ]);

            throw $exception;
        }

        foreach ($fichiers as $chemin) {
            $disque = Storage::disk('local');

            if ($disque->exists($chemin)) {
                if (! $disque->delete($chemin)) {
                    $echecsFichiers[] = $chemin;
                } else {
                    $fichiersSupprimes++;
                }
            }
        }

        if ($echecsFichiers !== []) {
            $this->ecrireRapport($lot, 'incomplet-fichiers', [
                'fichiers_supprimes' => $fichiersSupprimes,
                'fichiers_en_echec' => count($echecsFichiers),
                'lignes_supprimees' => $resultat['lignes_supprimees'],
                'lignes_restaurees' => $resultat['lignes_restaurees'],
            ]);

            throw new RuntimeException('Les données sont nettoyées en base, mais des fichiers privés restent à supprimer; relancez la commande pour reprendre.');
        }

        $resultat['fichiers_supprimes'] = $fichiersSupprimes;
        $rapport = $this->ecrireRapport($lot, 'termine', $resultat);

        DB::connection(config('essai.connection'))->transaction(function () use ($lot): void {
            $lotVerrouille = LotEssai::query()
                ->whereKey($lot->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lotVerrouille->etat !== 'nettoyage_fichiers') {
                throw new RuntimeException('Le lot a changé d’état avant la finalisation du nettoyage.');
            }

            $lot->traces()->delete();
            $lotVerrouille->forceFill(['etat' => 'nettoye', 'nettoye_le' => now()])->save();
        });

        return ['rapport' => $rapport] + $resultat;
    }

    /**
     * @param  Collection<int, TraceEssai>  $traces
     */
    private function verifierTraces(Collection $traces): void
    {
        foreach ($traces as $trace) {
            if (! in_array($trace->table_cible, self::TABLES_SUPPRIMABLES, true)) {
                throw new RuntimeException('Le lot contient un type de donnée non reconnu; nettoyage refusé.');
            }

            if (! in_array($trace->operation, ['creee', 'modifiee', 'supprimee'], true)) {
                throw new RuntimeException('Le lot contient une opération non reconnue; nettoyage refusé.');
            }

            if (
                in_array($trace->operation, ['modifiee', 'supprimee'], true)
                && in_array($trace->table_cible, self::TABLES_RESTAURABLES, true)
                && (! is_array($trace->instantane) || ! isset($trace->instantane['id']))
            ) {
                throw new RuntimeException('Un instantané de restauration est absent; nettoyage refusé.');
            }

            if (
                in_array($trace->operation, ['modifiee', 'supprimee'], true)
                && ! in_array($trace->table_cible, self::TABLES_RESTAURABLES, true)
            ) {
                throw new RuntimeException('Une donnée non restaurable a été modifiée ou supprimée; nettoyage refusé.');
            }
        }
    }

    /**
     * @param  Collection<int, TraceEssai>  $traces
     */
    private function verifierAucuneDonneeNonTracee(Collection $traces): void
    {
        foreach (self::TABLES_SANS_DONNEES_DE_DEPART as $table) {
            $identifiantsTraces = $traces
                ->where('table_cible', $table)
                ->pluck('identifiant_cible')
                ->all();
            $requete = DB::table($table);

            if ($identifiantsTraces !== []) {
                $requete->whereNotIn('id', $identifiantsTraces);
            }

            if ($requete->exists()) {
                throw new RuntimeException('La base contient une donnée non rattachée avec certitude au lot; nettoyage refusé.');
            }
        }
    }

    /**
     * @param  Collection<int, TraceEssai>  $traces
     * @return list<string>
     */
    private function fichiersASupprimer(Collection $traces): array
    {
        $fichiers = $traces->flatMap(fn (TraceEssai $trace): array => $trace->fichiers ?? [])
            ->unique()
            ->values()
            ->all();

        foreach ($fichiers as $chemin) {
            if (
                ! is_string($chemin)
                || ! Str::startsWith($chemin, 'ordonnances/')
                || str_contains($chemin, '..')
            ) {
                throw new RuntimeException('Un chemin de fichier sort du dossier privé autorisé; nettoyage refusé.');
            }
        }

        return $fichiers;
    }

    /**
     * @param  Collection<int, TraceEssai>  $traces
     * @return list<string>
     */
    private function courrielsFictifs(Collection $traces): array
    {
        return $traces
            ->where('table_cible', 'users')
            ->flatMap(fn (TraceEssai $trace): array => $trace->metadonnees['emails'] ?? [])
            ->filter(fn (string $email): bool => Str::endsWith(strtolower($email), '@'.strtolower((string) config('essai.email_domain'))))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, int>  $compte
     */
    private function ecrireRapport(LotEssai $lot, string $etat, array $compte): string
    {
        $repertoire = (string) config('essai.report_directory');
        File::ensureDirectoryExists($repertoire);
        $chemin = $repertoire.DIRECTORY_SEPARATOR.'nettoyage-'.$lot->id.'.json';
        $contenu = json_encode([
            'lot' => $lot->id,
            'etat' => $etat,
            'termine_le' => now()->toIso8601String(),
            'resultat' => $compte,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if (file_put_contents($chemin, $contenu, LOCK_EX) === false) {
            throw new RuntimeException('Le nettoyage a été effectué, mais le rapport local n’a pas pu être écrit.');
        }

        return $chemin;
    }

    private function verifierLot(LotEssai $lot): void
    {
        $this->verifierEmpreinte($lot->empreinte_base);
    }

    private function verifierEmpreinte(string $empreinte): void
    {
        if (! hash_equals($this->garde->empreinteAutorisee(), $empreinte)) {
            throw new RuntimeException('Le lot ne correspond pas à l’identité de la base MySQL autorisée.');
        }
    }

    private function verrouillerEtBloquerLeLot(LotEssai $lot): string
    {
        return DB::connection(config('essai.connection'))->transaction(function () use ($lot): string {
            $lotVerrouille = LotEssai::query()
                ->whereKey($lot->id)
                ->where('empreinte_base', $lot->empreinte_base)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lotVerrouille->etat, ['actif', 'nettoyage', 'nettoyage_fichiers'], true)) {
                throw new RuntimeException('Le lot n’est plus disponible pour le nettoyage.');
            }

            $etatInitial = $lotVerrouille->etat;

            if ($etatInitial === 'actif') {
                $lotVerrouille->forceFill(['etat' => 'nettoyage'])->save();
            }

            return $etatInitial;
        });
    }

    private function retablirLotActif(LotEssai $lot): void
    {
        DB::connection(config('essai.connection'))->transaction(function () use ($lot): void {
            $lotVerrouille = LotEssai::query()
                ->whereKey($lot->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lotVerrouille->etat === 'nettoyage') {
                $lotVerrouille->forceFill(['etat' => 'actif'])->save();
            }
        });
    }
}
