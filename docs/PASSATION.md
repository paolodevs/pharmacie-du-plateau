# Passation — Pharmacie du Plateau (Laravel 13, PHP ≥ 8.4.1, MySQL)

## Installer en local
1. `composer install`, `npm install` si besoin, copier `.env.example` en `.env`, puis `php artisan key:generate`.
2. Renseigner la base MySQL dans `.env` (jamais commitée).
3. `php artisan migrate`
4. Données de départ, **une par une** (ne pas lancer `php artisan db:seed` seul sur une base déjà utilisée : `HoraireSeeder` réécrit les horaires) :
   - `php artisan db:seed --class=PosteSeeder` (ajoute seulement les postes manquants)
   - `php artisan db:seed --class=PublicationSeeder` et `--class=ProduitSeeder` (n'ajoutent que ce qui manque)
   - `php artisan db:seed --class=HoraireSeeder` uniquement sur une base neuve
   - compte administratrice : renseigner `ADMIN_*` dans `.env` puis `php artisan db:seed --class=AdminSeeder`
5. `php artisan test` : tous les tests doivent passer (SQLite en mémoire).

## Architecture rapide
- Rôles : admin / employé / client. Postes et accès cochés par l'administratrice (`app/Support/Permissions.php`). Détails : `docs/ETAPE-*-LISEZMOI.md` et `docs/RAPPORT-*.md`.
- Règles à ne pas casser : l'administratrice ne gère pas les clients (suspension seulement) ; ordonnance visible seulement par la personne qui a pris la demande, supprimée au traitement ; jamais de contenu de demande, d'ordonnance, de réponse ou de tâche dans le journal ; accès contrôlés côté serveur.
- Tâches planifiées (`routes/console.php`) : `comptes:anonymiser`, `demandes:purger`, `journal:purger`. En production, cron : `php artisan schedule:run` chaque minute.

## Outil d'essai local (à RETIRER avant la mise en ligne)
Fichiers : tout ce qui contient `Essai` (commandes, middleware `ModeEssaiLocal`, observateur, `app/Support/Essai`, modèles `LotEssai`/`TraceEssai`), `config/essai.php`, la migration `2026_12_12_100000_create_essai_tracking_tables.php`, `tests/Feature/EssaiPreparationTest.php`, et les lignes liées dans `AppServiceProvider` et `bootstrap/app.php`.
Il ne fonctionne que si `APP_ENV=local` et si la base MySQL s'appelle exactement `pharmacie_du_plateau_essai` (hôte 127.0.0.1). Sinon il ne fait rien. Pour l'utiliser : créer cette base, `migrate`, seeders ciblés ci-dessus, puis `php artisan essai:comptes` (mots de passe affichés une seule fois). À la fin, supprimer la base d'essai (ne pas lancer `essai:nettoyer`).

## À décider / faire avant la mise en ligne
- Valider avec la pharmacienne : durées de conservation (ordonnance 7 j, demandes 12 mois, journal 12 mois, identité archivée 5 ans — **provisoires**), textes légaux (confidentialité, mentions), prix du catalogue et du miel, lien WhatsApp réel (`WHATSAPP_CONSEIL_URL`), images d'accueil (`public/assets/js/config.js`).
- Production : `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, PHP minimum 8.4.1, SMTP réel pour les liens de vérification des clients et de réinitialisation du mot de passe, `APP_URL` exact pour les liens signés, cron `schedule:run`, sauvegarde de la base avant `php artisan migrate --force` (la migration du journal retire des e-mails de façon irréversible).
- Les clients qui s’inscrivent eux-mêmes doivent vérifier leur adresse e-mail (lien signé valable 60 minutes) avant d’accéder à leur espace. Le personnel créé par l’administratrice reste vérifié par celle-ci et n’est pas soumis à ce parcours.
- Voir aussi `docs/LISTE-MISE-EN-LIGNE.md`.

## Retour arrière sécurisé des formats miel

La migration `2026_12_29_201141_add_media_and_honey_formats_to_produits_table.php` ajoute `produit_formats` et les références média des produits. Son retour arrière ne peut pas convertir plusieurs formats en un seul champ historique `produits.format` / `produits.prix_fcfa`. Il supprimerait également les références aux médias. Les fichiers eux-mêmes ne sont pas supprimés par la migration et pourraient devenir orphelins.

### Sauvegarde et vérification

Avant la migration, puis avant toute opération de retour arrière :

1. Mettre le site en maintenance et arrêter les écritures pendant la sauvegarde.
2. Exporter **toute la base**, y compris le schéma, les données et la table `migrations` ; ne pas se limiter à `produits` ou `produit_formats`. Avec MySQL, utiliser un fichier d’options client protégé hors du dépôt plutôt que d’inscrire les identifiants dans la commande :

   ```text
   mysqldump --defaults-extra-file="<fichier-client-protégé>" --single-transaction --routines --triggers --hex-blob <base> --result-file="<dossier-privé>/<instantané>.sql"
   ```

3. Sauvegarder au même instant tous les objets du disque `public`. Pour le disque local configuré ici, sa racine est `storage/app/public` ; si la production utilise un autre disque, notamment S3, sauvegarder le bucket et les versions d’objets correspondantes.
4. Produire une empreinte SHA-256 du fichier SQL et un manifeste associant chaque chemin relatif de média à son empreinte. Comparer les empreintes et le nombre de fichiers de la source et de la copie. Garder la sauvegarde et son manifeste hors du serveur applicatif.
5. Restaurer l’instantané dans une base isolée et dans un emplacement de médias isolé avant de le déclarer vérifié. Pour un dump MySQL créé avec `--databases`, la restauration s’effectue avec le client MySQL et le même fichier d’options protégé :

   ```text
   mysql --defaults-extra-file="<fichier-client-protégé>" --database="<base-isolée>" < "<dossier-privé>/<instantané>.sql"
   ```

   Restaurer aussi l’archive média dans un emplacement isolé, sans écraser les médias du site. Comparer les nombres de lignes des tables `produits`, `produit_formats`, `commandes_miel` et `commande_miel_historiques` (pour les tables présentes dans l’instantané) ; vérifier les valeurs `NULL` distinctes de `0`, les références de formats des commandes et la présence de chaque fichier référencé. Les empreintes des médias restaurés doivent correspondre au manifeste.

Ne pas lancer la migration en production si cette restauration d’essai ou une comparaison échoue. Faire une sauvegarde complète **après** la migration également : elle permet de rétablir l’état migré si une tentative de retour arrière échoue.

### Conditions de retour arrière et restauration

- Le `down()` de cette migration refuse maintenant de s’exécuter si `produit_formats` contient des lignes, si les colonnes média contiennent des références non nulles, ou si `commandes_miel` existe. Ces conditions évitent une suppression directe silencieuse ; une sauvegarde ne rend pas la conversion vers l’ancien schéma sans perte.
- Ne pas utiliser `php artisan migrate:rollback` comme procédure de retour arrière en production : les migrations plus récentes du même lot peuvent supprimer commandes et historiques avant que cette migration ne refuse de s’exécuter.
- Si des données ont été créées depuis la sauvegarde antérieure à la migration, revenir au code précédent tout en conservant le schéma actuel ; corriger ensuite par une migration vers l’avant. Ne pas restaurer un ancien instantané, car cela effacerait les écritures postérieures.
- Pour restaurer réellement l’état antérieur à la migration, arrêter toutes les écritures puis restaurer ensemble la sauvegarde complète de la base et celle des médias prises avant la migration, avant de déployer le code correspondant à cet ancien schéma. Cette méthode n’est sûre que si aucune écriture à conserver n’a eu lieu depuis cet instantané. Sinon, refuser la restauration et conserver le schéma courant.

Les tests de migration préparés dans `tests/Feature/ProduitFormatsMigrationTest.php` couvrent le refus lorsque des formats, médias ou tables dépendantes existent, ainsi que le cas vide. Ils n’ont pas été exécutés ; leur exécution et la répétition de la restauration dans une base isolée restent à valider avant toute opération réelle.
