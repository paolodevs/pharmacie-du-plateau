<?php

namespace App\Models;

use App\Notifications\ReinitialisationMotDePasse;
use App\Notifications\VerificationAdresseEmail;
use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

// "role" et "actif" ne sont volontairement PAS remplissables : ils ne se changent que par le code, jamais par un formulaire.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmailContract
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, MustVerifyEmailTrait, Notifiable;

    public const ROLES = ['admin', 'employe', 'client'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'actif' => 'boolean',
            'doit_changer_mot_de_passe' => 'boolean',
            'permissions' => 'array',
            'planning_postes' => 'array',
            'supprime_le' => 'datetime',
            'conditions_acceptees_le' => 'datetime',
            'derniere_connexion' => 'datetime',
        ];
    }

    /* ---------- Poste et accès ---------- */

    public function poste(): BelongsTo
    {
        return $this->belongsTo(Poste::class);
    }

    public function conversationsClient(): HasMany
    {
        return $this->hasMany(Conversation::class, 'client_id');
    }

    public function conversationsResponsable(): HasMany
    {
        return $this->hasMany(Conversation::class, 'responsable_id');
    }

    public function messagesEnvoyes(): HasMany
    {
        return $this->hasMany(Message::class, 'auteur_id');
    }

    public function lecturesMessages(): HasMany
    {
        return $this->hasMany(MessageRead::class);
    }

    /**
     * Accès réels de la personne :
     *  - administratrice : tous ;
     *  - employé : ceux cochés par l'administratrice (à défaut : « répondre aux demandes » seulement) ;
     *  - client : aucun.
     *
     * @return list<string>
     */
    public function permissionsEffectives(): array
    {
        if ($this->isAdmin()) {
            return Permissions::cles();
        }

        if ($this->isEmploye()) {
            return Permissions::nettoyer($this->permissions ?? Permissions::defautEmploye());
        }

        return [];
    }

    public function aPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionsEffectives(), true);
    }

    /** Poste de direction : peut se voir accorder la consultation de plannings (jamais sans choix de l'administratrice). */
    public function estDirection(): bool
    {
        return $this->isEmploye() && (bool) $this->poste?->direction;
    }

    /**
     * Identifiants des postes dont cette personne peut consulter le planning.
     * Administratrice : tous. Poste de direction : ceux cochés par l'administratrice. Les autres : aucun
     * (chacun voit toujours son propre planning, ce n'est pas géré ici).
     *
     * @return list<int>
     */
    public function postesPlanningVisibles(): array
    {
        if ($this->isAdmin()) {
            return Poste::pluck('id')->all();
        }

        if (! $this->estDirection()) {
            return [];
        }

        return Poste::whereIn('id', $this->planning_postes ?? [])->pluck('id')->all();
    }

    public function peutVoirPlanningEquipe(): bool
    {
        return $this->isAdmin() || ($this->estDirection() && $this->postesPlanningVisibles() !== []);
    }

    /**
     * Personnel dont cette personne peut consulter le planning :
     * administratrice = tout le personnel actif (sauf elle) ; poste de direction = les postes cochés pour elle.
     */
    public function personnelDontLePlanningEstVisible(): Builder
    {
        $requete = static::query()->personnel()->where('actif', true)->whereKeyNot($this->id);

        if ($this->isAdmin()) {
            return $requete;
        }

        return $requete->where('role', 'employe')->whereIn('poste_id', $this->postesPlanningVisibles());
    }

    /** Première page de gestion que cette personne a le droit d'ouvrir (null si aucune). */
    public function accueilGestion(): ?string
    {
        if ($this->isAdmin()) {
            return 'admin';
        }

        $pages = [
            'horaires.gerer' => 'admin-planning',
            'publications.gerer' => 'admin-publications',
            'catalogue.gerer' => 'admin-catalogue',
            'journal.voir' => 'journal-actions',
        ];

        foreach ($pages as $permission => $route) {
            if ($this->aPermission($permission)) {
                return $route;
            }
        }

        return null;
    }

    /* ---------- Filtres de listes ---------- */

    public function scopePersonnel(Builder $query): Builder
    {
        return $query->whereIn('role', ['admin', 'employe']);
    }

    public function scopeClients(Builder $query): Builder
    {
        return $query->where('role', 'client');
    }

    /** Exclut les comptes clients fermés par leur propriétaire. */
    public function scopeNonSupprimes(Builder $query): Builder
    {
        return $query->whereNull('supprime_le');
    }

    public function estSupprime(): bool
    {
        return $this->supprime_le !== null;
    }

    /** « j***@gmail.com » : permet à l'administratrice de reconnaître un client sans voir son adresse complète. */
    public function emailMasque(): string
    {
        [$local, $domaine] = array_pad(explode('@', (string) $this->email, 2), 2, '');

        return mb_substr($local, 0, 1).'***@'.$domaine;
    }

    /**
     * Suppression d'un compte CLIENT par lui-même :
     *  - son identité est archivée à part pour la durée de conservation (traçabilité de la pharmacie) ;
     *  - le compte devient inutilisable (plus de connexion possible) et son e-mail est libéré (réinscription possible) ;
     *  - ses sessions sont fermées.
     */
    public function fermerLeCompte(): void
    {
        DB::transaction(function () {
            // Ses demandes et ses ordonnances sont supprimées avec le compte (données de santé : on ne les garde pas).
            Demande::supprimerPourClient($this);

            $archive = ComptesArchive::create([
                'user_id' => $this->id,
                'nom' => $this->name,
                'email' => $this->email,
                'role' => $this->role,
                'inscrit_le' => $this->created_at,
                'supprime_le' => now(),
                'conserver_jusqu_au' => now()->addYears(max(1, (int) config('pharmacie.conservation_annees', 5))),
            ]);

            CommandeMiel::where('user_id', $this->id)->update([
                'user_id' => null,
                'compte_archive_id' => $archive->id,
            ]);
            CommandeMielHistorique::where('acteur_user_id', $this->id)->update([
                'acteur_user_id' => null,
                'acteur_archive_id' => $archive->id,
            ]);

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)->delete();
            }
            DB::table('password_reset_tokens')->where('email', $this->email)->delete();

            $this->forceFill([
                'name' => 'Compte supprimé',
                'email' => 'supprime-'.$this->id.'-'.Str::lower(Str::random(8)).'@compte-supprime.invalid',
                'password' => Str::random(64), // inconnu de tous
                'remember_token' => null,
                'actif' => false,
                'doit_changer_mot_de_passe' => false,
                'supprime_le' => now(),
            ])->save();
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isEmploye(): bool
    {
        return $this->role === 'employe';
    }

    /** Administratrice ou employé : tout compte qui travaille à la pharmacie. */
    public function estPersonnel(): bool
    {
        return in_array($this->role, ['admin', 'employe'], true);
    }

    /** Règle de mot de passe : 12 caractères minimum pour le personnel, 8 pour les clients. */
    public function reglesMotDePasse(): Password
    {
        return Password::min($this->estPersonnel() ? 12 : 8);
    }

    /** E-mail « mot de passe oublié » en français. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ReinitialisationMotDePasse($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerificationAdresseEmail);
    }

    /** Nom de la route où l'on arrive après la connexion, selon le rôle. */
    public function accueil(): string
    {
        return match ($this->role) {
            'admin' => 'admin',
            // Un employé sans l'accès « répondre aux demandes » arrive sur sa première page autorisée (ou l'accueil du site).
            'employe' => $this->aPermission('demandes.repondre') ? 'file-pro' : ($this->accueilGestion() ?? 'home'),
            default => 'espace-client',
        };
    }
}
