<?php

namespace App\Console\Commands;

use App\Models\LotEssai;
use App\Models\Poste;
use App\Models\User;
use App\Support\Essai\GardeBaseEssai;
use App\Support\Permissions;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class CreerComptesEssai extends Command
{
    protected $signature = 'essai:comptes';

    protected $description = 'Crée quatre comptes fictifs dans la base MySQL locale réservée aux essais.';

    public function handle(GardeBaseEssai $garde): int
    {
        try {
            $empreinte = $garde->empreinteAutorisee();
            $this->verifierSchema();
            $this->verifierBaseVide();
            [$postePharmacienne, $posteDirection] = $this->postesObligatoires();

            $comptes = $this->comptesFictifs($postePharmacienne, $posteDirection);
            $lotId = (string) Str::uuid();

            DB::connection(config('essai.connection'))->transaction(function () use ($empreinte, $lotId, $comptes): void {
                if (LotEssai::query()->where('etat', 'actif')->exists()) {
                    throw new RuntimeException('Un lot d’essai est déjà actif sur cette base.');
                }

                LotEssai::query()->create([
                    'id' => $lotId,
                    'empreinte_base' => $empreinte,
                    'etat' => 'actif',
                    'cree_le' => now(),
                ]);

                foreach ($comptes as $compte) {
                    $utilisateur = new User([
                        'name' => $compte['nom'],
                        'email' => $compte['email'],
                        'password' => $compte['mot_de_passe'],
                    ]);
                    $utilisateur->forceFill([
                        'role' => $compte['role'],
                        'actif' => true,
                        'doit_changer_mot_de_passe' => $compte['changer_mot_de_passe'],
                        'email_verified_at' => now(),
                        'poste_id' => $compte['poste_id'],
                        'permissions' => $compte['permissions'],
                        'planning_postes' => $compte['planning_postes'],
                        'conditions_acceptees_le' => $compte['conditions_acceptees_le'],
                    ])->save();
                }
            });
        } catch (QueryException|RuntimeException $exception) {
            $this->error($exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'La création a été annulée : la base d’essai ne respecte pas les préconditions de sécurité.');

            return self::FAILURE;
        }

        $this->info('Lot d’essai créé : '.$lotId);
        $this->warn('Ces mots de passe temporaires ne sont affichés qu’ici. Ne les copiez pas dans un ticket ou un journal.');
        $this->table(
            ['Profil', 'E-mail fictif', 'Mot de passe temporaire'],
            array_map(
                static fn (array $compte): array => [$compte['libelle'], $compte['email'], $compte['mot_de_passe']],
                $comptes
            )
        );

        return self::SUCCESS;
    }

    private function verifierSchema(): void
    {
        $connexion = config('database.default');
        $tables = [
            'essai_lots',
            'essai_traces',
            'users',
            'postes',
            'demandes',
            'taches_planning',
            'journal_actions',
            'comptes_archives',
            'password_reset_tokens',
            'sessions',
        ];

        foreach ($tables as $table) {
            if (! Schema::connection($connexion)->hasTable($table)) {
                throw new RuntimeException('Le schéma requis est incomplet. Préparez uniquement la base locale isolée, puis réessayez.');
            }
        }
    }

    private function verifierBaseVide(): void
    {
        foreach ([
            'users',
            'demandes',
            'taches_planning',
            'journal_actions',
            'comptes_archives',
            'password_reset_tokens',
            'sessions',
        ] as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException('La base contient déjà des comptes ou des données associées; aucun compte d’essai ne sera créé.');
            }
        }

        if (LotEssai::query()->where('etat', 'actif')->exists()) {
            throw new RuntimeException('Un lot d’essai est déjà actif sur cette base.');
        }
    }

    /**
     * @return array{Poste, Poste}
     */
    private function postesObligatoires(): array
    {
        $pharmacienne = Poste::query()->where('nom', 'Pharmacienne titulaire')->first();
        $direction = Poste::query()->where('nom', 'Responsable du personnel')->where('direction', true)->first();

        if (! $pharmacienne || ! $direction) {
            throw new RuntimeException('Les postes de départ manquent. Sur la base isolée, exécutez PosteSeeder avant cette commande.');
        }

        return [$pharmacienne, $direction];
    }

    /**
     * @return list<array{
     *     libelle: string,
     *     nom: string,
     *     email: string,
     *     mot_de_passe: string,
     *     role: string,
     *     changer_mot_de_passe: bool,
     *     poste_id: int|null,
     *     permissions: list<string>|null,
     *     planning_postes: list<int>|null,
     *     conditions_acceptees_le: \Illuminate\Support\Carbon|null
     * }>
     */
    private function comptesFictifs(Poste $postePharmacienne, Poste $posteDirection): array
    {
        $domaine = (string) config('essai.email_domain');

        return [
            $this->compte('Administratrice', 'Aminata Essai Admin', 'admin', 'admin', true, null, null, null, null, $domaine),
            $this->compte(
                'Pharmacienne / professionnelle',
                'Mariam Essai Pharmacienne',
                'pharmacienne',
                'employe',
                true,
                $postePharmacienne->id,
                Permissions::nettoyer($postePharmacienne->permissions),
                null,
                null,
                $domaine
            ),
            $this->compte(
                'Responsable de direction',
                'Seydou Essai Direction',
                'direction',
                'employe',
                true,
                $posteDirection->id,
                Permissions::nettoyer($posteDirection->permissions),
                [$postePharmacienne->id],
                null,
                $domaine
            ),
            $this->compte(
                'Client',
                'Fatou Essai Cliente',
                'client',
                'client',
                true,
                null,
                null,
                null,
                now(),
                $domaine
            ),
        ];
    }

    private function compte(
        string $libelle,
        string $nom,
        string $identifiant,
        string $role,
        bool $changerMotDePasse,
        ?int $posteId,
        ?array $permissions,
        ?array $planningPostes,
        ?\Illuminate\Support\Carbon $conditionsAccepteesLe,
        string $domaine
    ): array {
        return [
            'libelle' => $libelle,
            'nom' => $nom,
            'email' => $identifiant.'@'.$domaine,
            'mot_de_passe' => Str::random(48),
            'role' => $role,
            'changer_mot_de_passe' => $changerMotDePasse,
            'poste_id' => $posteId,
            'permissions' => $permissions,
            'planning_postes' => $planningPostes,
            'conditions_acceptees_le' => $conditionsAccepteesLe,
        ];
    }
}
