# Étape 5 : postes et droits d'accès

## Ce que ça fait
- **Postes** : pharmacienne titulaire, responsable du personnel, préparateur, caissier, vendeur, stagiaire, oscillaire, stagiaire oscillaire. L'administratrice peut les renommer, en ajouter, en supprimer (menu *Postes*).
- Un poste n'est qu'une **étiquette** avec des accès cochés d'office. Ce sont les **accès cochés pour chaque employé** qui comptent (menu *Comptes professionnels* → *Poste et accès*).
- Accès disponibles : répondre aux demandes · gérer horaires et gardes · gérer les publications · gérer miel et catalogue · consulter le journal.
- **Plannings** : seule l'administratrice voit le planning de tout le monde. Pour un **poste de direction** (pharmacienne titulaire, responsable du personnel ; case « Poste de direction » modifiable dans *Postes*), l'administratrice coche, employé par employé, **les postes dont il/elle peut voir le planning** (stagiaire, oscillaire, caissier…). Un poste ordinaire n'a jamais cette option. (L'affichage du planning lui-même arrive à l'étape 7.)
- Par défaut un(e) employé(e) a seulement « répondre aux demandes » (l'administratrice peut le retirer).
- L'administratrice a toujours tous les accès. Les pages Tableau de bord, Clients, Comptes et Postes restent **réservées à l'administratrice**, même si on coche tout.
- Le menu de gestion n'affiche que les pages autorisées ; un lien « Gestion » apparaît dans l'en-tête du site pour ceux qui y ont droit.
- Toute modification de poste ou d'accès est écrite dans le journal (accès ajoutés / retirés).
- Les accès sont lus à chaque page : un retrait de droit agit immédiatement, sans déconnexion.

## Installation (une commande à la fois)
1. Extraire le zip dans le projet (remplacer les fichiers).
2. `php artisan migrate`  (3 migrations ; la dernière ajoute « poste de direction » et « plannings consultables »)
3. `php artisan db:seed --class=PosteSeeder`  (ne crée que les postes manquants ; peut être relancé sans risque)
4. `php artisan test`
5. Vider les caches si besoin : `php artisan optimize:clear`

## Les employés déjà créés
Ils n'ont pas de poste ni d'accès choisis : ils gardent « répondre aux demandes » seulement. Ouvrez *Comptes professionnels → Poste et accès* pour chacun.

## Pour ajouter un accès plus tard
Une ligne dans `app/Support/Permissions.php`, puis protéger la route avec `->middleware('permission:nom.de.l.acces')`.

## À faire ensuite
Étape 6 : demandes (ordonnance / disponibilité) avec alerte aux employés connectés ; étape 7 : planning des employés et fréquence des gardes.
