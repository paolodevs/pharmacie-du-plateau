<?php

namespace App\Support\Essai;

use App\Models\LotEssai;
use App\Models\TraceEssai;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

class TraceurEssai
{
    private const TABLES_RESTAURABLES = ['horaires', 'gardes', 'postes', 'publications', 'produits'];

    public function __construct(private GardeBaseEssai $garde) {}

    public function verifierCreation(Model $model): void
    {
        if (! $this->garde->configurationCible()) {
            return;
        }

        $lot = $this->lotActif($this->garde->empreinteAutorisee());

        if ($lot && $model instanceof User && ! $this->adresseEssai($model->email)) {
            throw new RuntimeException('En mode essai, les comptes doivent utiliser une adresse du domaine réservé .test.');
        }
    }

    public function lotPour(Model $model): ?LotEssai
    {
        if (! $this->garde->configurationCible()) {
            return null;
        }

        $empreinte = $this->garde->empreinteAutorisee();
        $lot = $this->lotActif($empreinte);

        if (! $lot) {
            return null;
        }

        if (
            $model instanceof User
            && ! $this->adresseEssai($model->email)
            && ! $this->adresseAnonymisee($model)
        ) {
            throw new RuntimeException('En mode essai, aucune adresse réelle ne peut être enregistrée.');
        }

        if (app()->runningInConsole()) {
            return $lot;
        }

        $identifiantActeur = Auth::id();

        if ($identifiantActeur === null) {
            $identifiantActeur = match ($model->getTable()) {
                'demandes', 'taches_planning', 'comptes_archives', 'journal_actions' => $model->getAttribute('user_id'),
                default => null,
            };
        }

        if ($identifiantActeur !== null) {
            $estCompteEssai = TraceEssai::query()
                ->where('lot_id', $lot->id)
                ->where('table_cible', 'users')
                ->where('identifiant_cible', (string) $identifiantActeur)
                ->exists();

            if ($estCompteEssai) {
                return $lot;
            }
        }

        if ($model instanceof User && $this->adresseEssai($model->email)) {
            return $lot;
        }

        return null;
    }

    public function enregistrerCreation(Model $model, LotEssai $lot): void
    {
        $table = $model->getTable();

        $trace = TraceEssai::query()->firstOrCreate(
            [
                'lot_id' => $lot->id,
                'table_cible' => $table,
                'identifiant_cible' => (string) $model->getKey(),
            ],
            [
                'operation' => 'creee',
                'instantane' => null,
                'fichiers' => $this->fichiersDu($model),
                'metadonnees' => $this->metadonneesDu($model),
                'cree_le' => now(),
            ]
        );

        if ($trace->wasRecentlyCreated) {
            return;
        }

        $this->ajouterInformations($trace, $model);
    }

    public function enregistrerModificationAvant(Model $model, LotEssai $lot): void
    {
        $trace = $this->trouverTrace($model, $lot);

        if ($trace) {
            $this->ajouterInformations($trace, $model);

            return;
        }

        $table = $model->getTable();

        TraceEssai::query()->create([
            'lot_id' => $lot->id,
            'table_cible' => $table,
            'identifiant_cible' => (string) $model->getKey(),
            'operation' => 'modifiee',
            'instantane' => in_array($table, self::TABLES_RESTAURABLES, true)
                ? $model->getRawOriginal()
                : null,
            'fichiers' => $this->fichiersDu($model),
            'metadonnees' => $this->metadonneesDu($model),
            'cree_le' => now(),
        ]);
    }

    public function enregistrerSuppressionAvant(Model $model, LotEssai $lot): void
    {
        $trace = $this->trouverTrace($model, $lot);

        if ($trace) {
            if ($trace->operation === 'modifiee') {
                $trace->operation = 'supprimee';
            }

            $this->ajouterInformations($trace, $model);

            return;
        }

        $table = $model->getTable();

        TraceEssai::query()->create([
            'lot_id' => $lot->id,
            'table_cible' => $table,
            'identifiant_cible' => (string) $model->getKey(),
            'operation' => 'supprimee',
            'instantane' => in_array($table, self::TABLES_RESTAURABLES, true)
                ? $model->getRawOriginal()
                : null,
            'fichiers' => $this->fichiersDu($model),
            'metadonnees' => $this->metadonneesDu($model),
            'cree_le' => now(),
        ]);
    }

    private function lotActif(string $empreinte): ?LotEssai
    {
        $lots = LotEssai::query()
            ->whereIn('etat', ['actif', 'nettoyage', 'nettoyage_fichiers'])
            ->where('empreinte_base', $empreinte)
            ->limit(2)
            ->get();

        if ($lots->count() > 1) {
            throw new RuntimeException('Plusieurs lots d’essai actifs rendent la traçabilité ambiguë.');
        }

        $lot = $lots->first();

        if ($lot && $lot->etat !== 'actif') {
            throw new RuntimeException('Les écritures sont suspendues pendant le nettoyage du lot d’essai.');
        }

        return $lot;
    }

    private function trouverTrace(Model $model, LotEssai $lot): ?TraceEssai
    {
        return TraceEssai::query()
            ->where('lot_id', $lot->id)
            ->where('table_cible', $model->getTable())
            ->where('identifiant_cible', (string) $model->getKey())
            ->first();
    }

    private function ajouterInformations(TraceEssai $trace, Model $model): void
    {
        $fichiers = array_values(array_unique([
            ...($trace->fichiers ?? []),
            ...$this->fichiersDu($model),
        ]));
        $metadonnees = $trace->metadonnees ?? [];

        foreach ($this->metadonneesDu($model)['emails'] ?? [] as $email) {
            $metadonnees['emails'] = array_values(array_unique([
                ...($metadonnees['emails'] ?? []),
                $email,
            ]));
        }

        $trace->forceFill([
            'fichiers' => $fichiers ?: null,
            'metadonnees' => $metadonnees ?: null,
            'mis_a_jour_le' => now(),
        ])->save();
    }

    private function fichiersDu(Model $model): array
    {
        if ($model->getTable() !== 'demandes') {
            return [];
        }

        $chemin = $model->getAttribute('ordonnance_chemin');

        if (! is_string($chemin) || $chemin === '') {
            return [];
        }

        if (! Str::startsWith($chemin, 'ordonnances/') || str_contains($chemin, '..')) {
            throw new RuntimeException('Le chemin d’un fichier d’essai ne respecte pas le dossier privé autorisé.');
        }

        return [$chemin];
    }

    private function metadonneesDu(Model $model): array
    {
        if (! $model instanceof User) {
            return [];
        }

        $emails = [];

        foreach ([$model->getRawOriginal('email'), $model->email] as $email) {
            if (is_string($email) && $this->adresseEssai($email)) {
                $emails[] = strtolower($email);
            }
        }

        return ['emails' => array_values(array_unique($emails))];
    }

    private function adresseEssai(?string $email): bool
    {
        return is_string($email)
            && Str::endsWith(strtolower($email), '@'.strtolower((string) config('essai.email_domain')));
    }

    private function adresseAnonymisee(User $user): bool
    {
        return $user->supprime_le !== null
            && Str::endsWith(strtolower((string) $user->email), '@compte-supprime.invalid');
    }
}
