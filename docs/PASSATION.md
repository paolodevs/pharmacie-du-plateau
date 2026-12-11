# Passation — Pharmacie du Plateau (Laravel 13, PHP ≥ 8.3, MySQL)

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
- Production : `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, PHP 8.4 conseillé, SMTP réel pour « mot de passe oublié », cron `schedule:run`, sauvegarde de la base avant `php artisan migrate --force` (la migration du journal retire des e-mails de façon irréversible).
- Décision en attente : vérification des e-mails des clients.
- Voir aussi `docs/LISTE-MISE-EN-LIGNE.md`.
