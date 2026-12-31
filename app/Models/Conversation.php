<?php

namespace App\Models;

use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    public const STATUTS = [
        'envoyee' => 'Envoyée',
        'en_cours' => 'En cours',
        'en_attente' => 'En attente de précision',
        'reponse_disponible' => 'Réponse disponible',
        'cloturee' => 'Clôturée',
    ];

    protected $fillable = [
        'client_id',
        'responsable_id',
        'statut',
        'fermee_par_id',
        'fermee_par_role',
        'fermee_le',
    ];

    protected function casts(): array
    {
        return [
            'fermee_le' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function fermeePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fermee_par_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function estCloturee(): bool
    {
        return $this->statut === 'cloturee';
    }

    /**
     * @param  Collection<int, Message>  $messages
     */
    public function marquerCommeLusPar(User $lecteur, Collection $messages): void
    {
        $roleAuteurAttendu = $lecteur->role === 'client' ? 'personnel' : 'client';
        $maintenant = now();
        $lectures = $messages
            ->where('auteur_role', $roleAuteurAttendu)
            ->map(fn (Message $message): array => [
                'message_id' => $message->id,
                'user_id' => $lecteur->id,
                'lu_le' => $maintenant,
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ])
            ->values()
            ->all();

        foreach (array_chunk($lectures, 500) as $lot) {
            MessageRead::query()->insertOrIgnore($lot);
        }

        if ($lecteur->role !== 'client' || $this->estCloturee()) {
            return;
        }

        $reponseEncoreNonLue = $this->messages()
            ->where('auteur_role', 'personnel')
            ->whereDoesntHave('lectures', fn (Builder $query) => $query->where('user_id', $lecteur->id))
            ->exists();

        if ($this->statut !== 'reponse_disponible' || $reponseEncoreNonLue) {
            return;
        }

        $derniereReponse = $this->messages()
            ->where('auteur_role', 'personnel')
            ->latest('id')
            ->first();

        $this->forceFill([
            'statut' => $derniereReponse?->demande_precision ? 'en_attente' : 'en_cours',
        ])->save();
    }

    public function cloturerPar(User $acteur): void
    {
        $this->forceFill([
            'statut' => 'cloturee',
            'fermee_par_id' => $acteur->id,
            'fermee_par_role' => $acteur->role,
            'fermee_le' => now(),
        ])->save();
    }
}
