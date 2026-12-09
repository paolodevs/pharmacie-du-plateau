# Étape 3 : mots de passe (oublié, changer, provisoire)

## Ce que ça ajoute
- **Mot de passe oublié** : `/mot-de-passe-oublie` → e-mail avec un lien (valable 60 min, usage unique) → `/reinitialisation/{jeton}`.
  La réponse est toujours la même, que l'adresse existe ou non. Un compte désactivé ne reçoit rien.
- **Changer mon mot de passe** (connecté) : `/mot-de-passe`. Mot de passe actuel exigé. Les autres appareils sont déconnectés.
- **Mot de passe provisoire** : un compte créé par l'admin, un mot de passe réinitialisé par l'admin, et l'admin créé par `AdminSeeder`
  doivent choisir leur propre mot de passe à la première connexion : toutes les autres pages les renvoient vers `/mot-de-passe`.
- Règle : 8 caractères minimum pour un client, 12 pour le personnel.
- Journal : « mot de passe changé » et « mot de passe réinitialisé (lien par e-mail) » pour le personnel (jamais le mot de passe).

## Où copier les fichiers (en gardant les chemins)
NOUVEAUX
- app/Http/Controllers/MotDePasseController.php
- app/Http/Middleware/ForcerChangementMotDePasse.php
- app/Notifications/ReinitialisationMotDePasse.php   (dossier Notifications à créer)
- database/migrations/2026_12_07_100000_add_doit_changer_mot_de_passe_to_users_table.php
- resources/views/pages/client/mot-de-passe-oublie.blade.php
- resources/views/pages/client/nouveau-mot-de-passe.blade.php
- resources/views/pages/client/mot-de-passe.blade.php
- tests/Feature/MotDePasseTest.php

REMPLACÉS (si ton patron a modifié l'un d'eux, ajoute plutôt les lignes à la main)
- app/Models/User.php, app/Models/JournalAction.php
- app/Http/Controllers/ComptesController.php
- bootstrap/app.php            ⚠ à copier dans bootstrap/, pas à la racine
- database/seeders/AdminSeeder.php
- routes/web.php
- resources/views/partials/admin-sidebar.blade.php, partials/header.blade.php
- resources/views/pages/client/connexion.blade.php, profil.blade.php

À SUPPRIMER (plus utilisé) : resources/views/pages/client/reinitialisation.blade.php
(l'adresse /reinitialisation existe toujours : elle renvoie vers « mot de passe oublié »)

## Commandes
    php artisan migrate
    php artisan route:list --name=password
    php artisan test

## Tester « mot de passe oublié » en local
Avec MAIL_MAILER=log, aucun e-mail ne part : le message, lien compris, est écrit dans `storage/logs/laravel.log`.
Cherche la dernière ligne « Choisir un nouveau mot de passe » et copie l'adresse qui suit dans ton navigateur.

## Tester le mot de passe provisoire
1. Crée un compte employé avec un autre compte admin (ou passe `doit_changer_mot_de_passe` à 1 dans phpMyAdmin).
2. Connecte-toi avec ce compte : tu arrives sur « Changer mon mot de passe » et rien d'autre n'est accessible.
3. Change le mot de passe : tu arrives dans ton espace.
