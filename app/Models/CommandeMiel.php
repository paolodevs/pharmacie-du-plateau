<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommandeMiel extends Model
{
    protected $table = 'commandes_miel';

    public const STATUTS = [
        'en_attente' => 'En attente',
        'en_traitement' => 'En traitement',
        'prete' => 'Prête à retirer',
        'retiree' => 'Retirée',
        'annulee' => 'Annulée',
    ];

    private const TRANSITIONS = [
        'en_attente' => ['en_traitement', 'annulee'],
        'en_traitement' => ['prete', 'annulee'],
        'prete' => ['retiree'],
        'retiree' => [],
        'annulee' => [],
    ];

    protected $fillable = [
        'user_id',
        'compte_archive_id',
        'produit_id',
        'produit_format_id',
        'produit_nom',
        'format_nom',
        'quantite',
        'prix_unitaire_fcfa',
        'montant_total_fcfa',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'integer',
            'prix_unitaire_fcfa' => 'integer',
            'montant_total_fcfa' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function compteArchive(): BelongsTo
    {
        return $this->belongsTo(ComptesArchive::class, 'compte_archive_id');
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }

    public function produitFormat(): BelongsTo
    {
        return $this->belongsTo(ProduitFormat::class);
    }

    public function historiques(): HasMany
    {
        return $this->hasMany(CommandeMielHistorique::class)->oldest('created_at')->orderBy('id');
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function peutPasserA(string $statut): bool
    {
        return in_array($statut, self::TRANSITIONS[$this->statut] ?? [], true);
    }

    /**
     * @return list<string>
     */
    public function statutsSuivants(): array
    {
        return self::TRANSITIONS[$this->statut] ?? [];
    }
}
