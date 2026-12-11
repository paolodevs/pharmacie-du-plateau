# Étape 6 : demandes des clients (ordonnance / disponibilité) + alertes

## Ce que ça fait
**Client** (page « Mes demandes »)
- Deux types : *ordonnance* (photo JPG/PNG ou PDF, 5 Mo max, **facultatif** : le texte seul suffit) et *disponibilité d'un produit* (texte).
- Pour envoyer un fichier, le client coche qu'il a compris que l'ordonnance est une donnée de santé, vue seulement par l'équipe habilitée et supprimée dès le traitement.
- Il suit l'état (Reçue / En cours / Traitée), lit la réponse, ou retire sa demande (tant qu'elle n'est pas en cours de traitement). Maximum 10 demandes en attente.
- Bloc « conseil médical » = simple lien WhatsApp (**lien d'exemple** pour l'instant).

**Personnel** (accès « répondre aux demandes », donné par défaut, retirable par l'administratrice)
- Page « Demandes à traiter » (`/file-pro`) : file réelle. Les anciennes pages de démonstration `detail-pro` et `notifications-pro` renvoient vers elle.
- **Alerte rouge** : tous les employés connectés qui ont l'accès reçoivent une fenêtre rouge dès qu'une demande arrive (vérification toutes les 10 s) et à l'ouverture de leur session s'il y en a en attente. Elle ne montre que le *type* et l'*heure* : jamais de nom ni de donnée de santé.
- **Prendre en charge** : une seule personne à la fois (opération atomique en base). Les autres voient « prise en charge par X ». Possibilité de **libérer** (la personne ou l'administratrice).
- L'**ordonnance n'est visible que par la personne qui a pris la demande**, via une page contrôlée (aucune adresse publique, stockage `storage/app/private`).
- **Répondre** : la réponse s'affiche chez le client, la demande passe à « Traitée » et **le fichier est supprimé aussitôt** (la demande et la réponse restent).
- Le journal garde « qui a pris / traité quoi », jamais le contenu.

**Suppressions automatiques**
- Compte client supprimé → ses demandes et fichiers sont supprimés.
- `php artisan demandes:purger` (planifié chaque jour) : supprime les ordonnances **jamais traitées** après `ORDONNANCE_JOURS` jours (7 par défaut) et les demandes traitées après `DEMANDES_CONSERVATION_MOIS` mois (12 par défaut). Valeurs **provisoires** à valider avec la pharmacienne.

## Corrections de l'audit incluses
- Désactiver un compte / changer un rôle annule aussi les cookies « se souvenir de moi ».
- Création d'un compte : on peut cocher les accès directement (le poste coche d'office ses accès habituels).
- Changer de poste dans « Poste et accès » ne décoche plus les plannings choisis.
- Poste « Auxiliaire » ajouté à la liste de départ.
- Un employé sans l'accès « demandes » arrive après connexion sur sa première page autorisée (ou l'accueil), pas sur une page interdite.

## À FAIRE À LA MAIN (2 fichiers du front, 3 lignes) — important
Ces deux fichiers appartiennent au front : je ne les remplace pas pour ne pas écraser le travail de ton collègue.

1. `resources/views/layouts/app.blade.php` : juste **avant** `</body>`, ajouter la ligne
   `@include('partials.alerte-demandes')`
2. `resources/views/layouts/admin.blade.php` : même ligne avant `</body>`, et vers la ligne 37 remplacer
   `href="{{ route('admin') }}"` par `href="{{ route(auth()->user()->accueilGestion() ?? 'home') }}"`
   (corrige le lien « Gestion » qui renvoyait un employé vers une page interdite).

Si le collègue refait ces layouts, il doit garder ces lignes. Le test `l alerte est inseree dans les pages du personnel` échoue si elle disparaît.

## Installation (une commande à la fois)
1. Extraire le zip dans le projet (remplacer).
2. Faire les 2 modifications ci-dessus.
3. `php artisan migrate`
4. `php artisan db:seed --class=PosteSeeder` (ajoute « Auxiliaire »)
5. `php artisan test`
6. Facultatif dans `.env` : `WHATSAPP_CONSEIL_URL=...`, `ORDONNANCE_JOURS=7`, `DEMANDES_CONSERVATION_MOIS=12`, puis `php artisan config:clear`.

## Essai dans le navigateur
1. Client : « Mes demandes » → envoyer une demande avec une photo, puis une demande de disponibilité.
2. Dans un autre navigateur (ou fenêtre privée), connecté en employé : la fenêtre rouge apparaît en moins de 10 s.
3. Ouvrir → Prendre en charge → Voir l'ordonnance → Répondre. Chez le client : la réponse apparaît, « ordonnance supprimée ».
4. Vérifier que `storage/app/private/ordonnances` est vide après la réponse.

## À confirmer avec la pharmacienne avant la mise en ligne
- Délai de suppression d'une ordonnance jamais traitée (7 j ?) et durée de conservation des demandes traitées.
- Ajouter à la page Confidentialité un paragraphe « Ordonnances et demandes » : finalité, qui les voit, suppression dès le traitement, délai, droit de retrait. (Je rédige le texte dès que ces durées sont fixées.)
- Le vrai lien WhatsApp du médecin.
- Production : le cron `php artisan schedule:run` (chaque minute) est nécessaire pour la purge.
