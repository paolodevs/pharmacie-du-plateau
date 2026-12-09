<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Crée le premier compte administrateur à partir du .env :
 *   ADMIN_NAME="..."  ADMIN_EMAIL="..."  ADMIN_PASSWORD="..." (12 caractères minimum)
 * Le mot de passe du .env est PROVISOIRE : à la première connexion, l'administrateur est obligé d'en choisir un nouveau.
 * Si l'adresse appartient déjà à un administrateur, il est simplement réactivé (mot de passe inchangé).
 * Si elle appartient à un client ou à un employé, rien n'est modifié : on ne promeut jamais un compte existant par ce moyen.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('pharmacie.admin.email');
        $motDePasse = config('pharmacie.admin.mot_de_passe');

        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->command?->error('ADMIN_EMAIL manquant ou invalide dans le fichier .env.');

            return;
        }

        $user = User::firstOrNew(['email' => $email]);
        $nouveau = ! $user->exists;

        // Sécurité : une adresse qui appartient déjà à un client ou à un employé n'est JAMAIS promue automatiquement
        // (une faute de frappe dans ADMIN_EMAIL donnerait sinon les pleins pouvoirs à quelqu'un d'autre).
        if (! $nouveau && ! $user->isAdmin()) {
            $this->command?->error("Un compte existe déjà avec l'adresse {$email} (rôle : {$user->role}). Il n'est pas promu administrateur automatiquement : choisissez une autre adresse dans ADMIN_EMAIL.");

            return;
        }

        if ($nouveau) {
            if (! $motDePasse || strlen($motDePasse) < 12) {
                $this->command?->error('ADMIN_PASSWORD manquant ou trop court (12 caractères minimum) dans le fichier .env.');

                return;
            }
            $user->password = $motDePasse; // haché automatiquement (cast "hashed")
            $user->name = config('pharmacie.admin.nom');
            $user->doit_changer_mot_de_passe = true; // mot de passe provisoire : à changer dès la première connexion
        }

        $user->role = 'admin';
        $user->actif = true;
        $user->email_verified_at ??= now();
        $user->save();

        $this->command?->info($nouveau
            ? "Compte administrateur créé : {$email}"
            : "Le compte administrateur {$email} existait déjà (mot de passe inchangé, compte actif).");
    }
}
