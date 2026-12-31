# Étape 4 : comptes personnel / clients, suppression, consentement

## Les règles mises en place
- **Personnel** : seule l'administratrice crée, change le rôle, désactive, réinitialise le mot de passe ou **supprime définitivement** un compte du personnel. Il faut désactiver un compte avant de le supprimer. Elle ne peut pas modifier ni supprimer son propre compte. Les actions passées d'une personne supprimée restent dans le journal avec son nom et son e-mail de l'époque.
- **Mot de passe du personnel** : l'administratrice fixe un mot de passe provisoire à la création, et peut en refixer un tant que la personne ne l'a pas changé. Dès que la personne a choisi le sien, c'est fini : l'administratrice ne peut plus le modifier, la personne utilise « Mot de passe oublié ».
- **Clients** : ils créent leur compte eux-mêmes (`/inscription`) et doivent vérifier leur adresse e-mail avant d'accéder à leur espace. Ils modifient leur nom et leur e-mail et suppriment leur compte depuis `/profil`. Changer l'e-mail demande le mot de passe et déclenche une nouvelle vérification; supprimer le compte demande aussi le mot de passe.
- **Comptes clients existants** : ceux dont l'adresse n'a pas encore été vérifiée devront la confirmer une fois après le déploiement. Ils peuvent demander un nouveau lien depuis la page de vérification; aucun compte n'est marqué comme vérifié automatiquement.
- **Administratrice et clients** : écran `Clients` (menu admin) réduit : nom, date d'inscription, état, e-mail masqué. Elle ne peut que **suspendre** ou **réactiver**. Plus de changement de rôle, de mot de passe ou de suppression sur un client.
- **Suppression d'un client** : le compte devient inutilisable et son e-mail est libéré (il peut se réinscrire). Son nom, son e-mail et la date d'inscription sont archivés dans la table `comptes_archives` pour la traçabilité, pendant `CONSERVATION_ANNEES` ans (5 par défaut : **valeur provisoire à fixer avec la pharmacienne**). Ensuite `php artisan comptes:anonymiser` efface le nom et l'e-mail de l'archive.
- **Inscription** : case obligatoire « j'accepte la confidentialité et les conditions d'utilisation ». La date d'acceptation est enregistrée.
- **Pages** : `/conditions-utilisation` (texte provisoire à valider) et `/confidentialite` mise à jour (conservation après suppression).

## Fichiers à copier (en gardant les chemins)
NOUVEAUX
- app/Http/Controllers/ClientsController.php, ProfilController.php
- app/Models/ComptesArchive.php
- app/Console/Commands/AnonymiserComptes.php   (le dossier Console/Commands est à créer)
- database/migrations/2026_12_08_100000_…, 2026_12_08_100100_…, 2026_12_08_100200_… (3 fichiers)
- resources/views/pages/admin/admin-clients.blade.php
- resources/views/pages/vitrine/conditions.blade.php
- tests/Feature/ClientsTest.php, ProfilTest.php

REMPLACÉS
- app/Http/Controllers/AuthController.php, ComptesController.php
- app/Models/User.php, JournalAction.php
- config/pharmacie.php
- routes/web.php, routes/console.php
- resources/views/partials/admin-sidebar.blade.php, partials/footer.blade.php
- resources/views/pages/admin/admin-comptes.blade.php, journal-actions.blade.php
- resources/views/pages/client/profil.blade.php, inscription.blade.php
- resources/views/pages/vitrine/confidentialite.blade.php
- tests/Feature/ComptesTest.php, ConnexionTest.php, MotDePasseTest.php

## Commandes
    php artisan migrate
    php artisan route:list --name=profil
    php artisan test

## Essais à faire dans le navigateur
1. Inscription sans cocher la case : refusée. Avec la case : compte créé en attente de vérification par e-mail.
2. Vérifier le lien reçu avant d'accéder à l'espace client; un lien expiré ou déjà utilisé est refusé.
3. `/profil` : changer le nom ; changer l'e-mail (mot de passe demandé et nouvelle vérification) ; supprimer le compte.
4. Après suppression : impossible de se reconnecter ; se réinscrire avec la même adresse marche.
5. Admin > Clients : suspendre puis réactiver un client de test.
6. Admin > Comptes professionnels : désactiver puis supprimer un employé de test ; regarder le journal.

## À faire plus tard
- Valider avec la pharmacienne : durée de conservation, textes de confidentialité et de conditions.
- Sur l'hébergement : une tâche planifiée qui lance `php artisan schedule:run` chaque minute, pour l'anonymisation quotidienne.
