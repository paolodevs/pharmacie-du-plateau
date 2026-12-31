<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalAction extends Model
{
    protected $fillable = ['user_id', 'auteur', 'action', 'cible_type', 'cible_id', 'details', 'ip'];

    protected $casts = ['details' => 'array'];

    /** Libellés affichés dans le journal. Toute nouvelle action doit être ajoutée ici. */
    public const LIBELLES = [
        'connexion' => 'Connexion',
        'deconnexion' => 'Déconnexion',
        'garde.creee' => 'Garde créée',
        'garde.modifiee' => 'Garde modifiée',
        'garde.supprimee' => 'Garde supprimée',
        'gardes.generees' => 'Gardes générées',
        'horaires.modifies' => 'Horaires modifiés',
        'compte.cree' => 'Compte créé',
        'compte.role_modifie' => 'Rôle modifié',
        'compte.desactive' => 'Compte désactivé',
        'compte.reactive' => 'Compte réactivé',
        'compte.mot_de_passe_reinitialise' => 'Mot de passe réinitialisé',
        'compte.mot_de_passe_change' => 'Mot de passe changé par la personne',
        'compte.mot_de_passe_oublie' => 'Mot de passe réinitialisé (lien par e-mail)',
        'compte.supprime' => 'Compte du personnel supprimé',
        'compte.acces_modifies' => 'Poste ou accès modifiés',
        'demande.prise' => 'Demande prise en charge',
        'demande.liberee' => 'Demande libérée',
        'demande.transferee' => 'Demande transférée',
        'demande.traitee' => 'Demande traitée (ordonnance supprimée)',
        'planning.verifiee' => 'Tâche de planning vérifiée',
        'poste.cree' => 'Poste créé',
        'poste.modifie' => 'Poste modifié',
        'poste.supprime' => 'Poste supprimé',
        'client.suspendu' => 'Compte client suspendu',
        'client.reactive' => 'Compte client réactivé',
        'publication.creee' => 'Publication créée',
        'publication.modifiee' => 'Publication modifiée',
        'publication.publiee' => 'Publication publiée',
        'publication.retiree' => 'Publication retirée',
        'publication.supprimee' => 'Publication supprimée',
        'produit.cree' => 'Produit créé',
        'produit.modifie' => 'Produit modifié',
        'produit.supprime' => 'Produit supprimé',
        'commande_miel.creee' => 'Commande de miel créée',
        'commande_miel.statut_modifie' => 'État d’une commande de miel modifié',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function libelle(): string
    {
        return self::LIBELLES[$this->action] ?? $this->action;
    }

    /**
     * Enregistre une action de la personne connectée.
     * $details : informations utiles et non sensibles (dates, nombre…), jamais de mot de passe ni de donnée de santé.
     */
    public static function enregistrer(string $action, ?Model $cible = null, array $details = []): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'auteur' => auth()->user()?->name,
            'action' => $action,
            'cible_type' => $cible ? class_basename($cible) : null,
            'cible_id' => $cible?->getKey(),
            'details' => $details ?: null,
            'ip' => request()->ip(),
        ]);
    }
}
