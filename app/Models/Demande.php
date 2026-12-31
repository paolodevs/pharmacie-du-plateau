<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class Demande extends Model
{
    public const TYPES = [
        'ordonnance' => 'Ordonnance',
        'disponibilite' => 'Disponibilité d’un produit',
    ];

    public const STATUTS = [
        'nouvelle' => 'Reçue',
        'en_cours' => 'En cours de traitement',
        'traitee' => 'Traitée',
    ];

    /** Seuls ces champs viennent d'un formulaire ; le statut et la prise en charge ne se changent que par le code. */
    protected $fillable = ['user_id', 'type', 'message', 'ordonnance_chemin', 'ordonnance_mime'];

    protected function casts(): array
    {
        return [
            'prise_le' => 'datetime',
            'traitee_le' => 'datetime',
            'ordonnance_supprimee_le' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function prisePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prise_par_id');
    }

    public function transferts(): HasMany
    {
        return $this->hasMany(DemandeTransfert::class)->oldest();
    }

    public function scopeATraiter(Builder $query): Builder
    {
        return $query->whereIn('statut', ['nouvelle', 'en_cours']);
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function aUneOrdonnance(): bool
    {
        return $this->ordonnance_chemin !== null;
    }

    /**
     * Prise en charge « atomique » : une seule requête SQL qui ne réussit que si la demande est encore « nouvelle ».
     * Si deux employés cliquent en même temps, un seul obtient « true ».
     */
    public function prendrePar(User $user): bool
    {
        $lignes = static::whereKey($this->getKey())
            ->where('statut', 'nouvelle')
            ->update([
                'statut' => 'en_cours',
                'prise_par_id' => $user->id,
                'prise_le' => now(),
                'updated_at' => now(),
            ]);

        return $lignes === 1;
    }

    public static function disque()
    {
        return Storage::disk('local'); // storage/app/private : jamais accessible par une adresse web
    }

    /** Efface le fichier d'ordonnance (la demande, elle, reste avec sa réponse). */
    public function supprimerOrdonnance(): bool
    {
        $chemin = $this->ordonnance_chemin;

        if ($chemin === null) {
            return true;
        }

        $disque = static::disque();

        if ($disque->exists($chemin) && ! $disque->delete($chemin)) {
            Log::warning('Suppression d\'ordonnance impossible', ['demande' => $this->id]);

            return false;
        }

        $this->forceFill(['ordonnance_chemin' => null, 'ordonnance_mime' => null, 'ordonnance_supprimee_le' => now()])->save();

        return true;
    }

    /** Suppression d'un compte client : ses demandes et ses fichiers disparaissent aussi. */
    public static function supprimerPourClient(User $client): void
    {
        static::where('user_id', $client->id)->get()->each(function (self $demande) {
            if ($demande->ordonnance_chemin !== null) {
                static::disque()->delete($demande->ordonnance_chemin);
            }
            $demande->delete();
        });
    }
}
