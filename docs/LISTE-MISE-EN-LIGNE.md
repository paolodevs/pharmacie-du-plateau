# Liste de mise en ligne : Pharmacie du Plateau

À faire dans l'ordre, sur le serveur d'hébergement.

## 1. Fichier .env du serveur (jamais envoyé sur GitHub, jamais partagé)
    APP_ENV=production
    APP_DEBUG=false            # sinon les erreurs montrent des détails internes
    APP_URL=https://adresse-reelle-du-site
    APP_LOCALE=fr  (ou en, voir plus bas)
    DB_*                       # les identifiants de la base de l'hébergeur (pas root, pas sans mot de passe)
    SESSION_DRIVER=database
    SESSION_SECURE_COOKIE=true # si le site est en https
    MAIL_MAILER=smtp  + MAIL_HOST / MAIL_PORT / MAIL_USERNAME / MAIL_PASSWORD / MAIL_FROM_ADDRESS (sinon « mot de passe oublié » n'envoie rien)
    ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD   # la vraie personne, mot de passe provisoire d'au moins 12 caractères

## 2. Clé de l'application
    php artisan key:generate --force
Une NOUVELLE clé pour la production : ne reprends pas celle de ton ordinateur.

## 3. Base de données
    php artisan migrate --force
    php artisan db:seed --class=HoraireSeeder
    php artisan db:seed --class=AdminSeeder

## 4. Nettoyage
- Retire la ligne ADMIN_PASSWORD du .env du serveur (une fois l'admin créé).
- Vérifie qu'aucun compte de test n'existe (tableau « Comptes » de l'admin, ou phpMyAdmin).
- L'administratrice se connecte avec le mot de passe provisoire : le site lui impose d'en choisir un nouveau.

## 5. Optimisation (après chaque mise à jour du code)
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
Après un changement du .env, relance `php artisan config:cache`.

## 6. Vérifications finales
- https://…/admin sans être connecté → renvoie vers la connexion.
- Compte client → /admin donne « 403 ».
- « Mot de passe oublié » reçoit bien l'e-mail.
- Une page qui n'existe pas affiche la page 404 propre.
- Le dossier public/ est la racine du site (document root). Le reste du projet n'est pas accessible depuis le navigateur.

## 7. Ajouts après l'audit (à ne pas oublier)
- **Base neuve** : l'hébergement démarre avec une base vide. Les migrations des rôles (`add_role…` puis `set_default_role…`) n'y posent aucun problème ; elles ne sont délicates que sur une base déjà remplie.
- **Sessions** : garde `SESSION_DRIVER=database` (valeur par défaut). C'est lui qui permet de déconnecter immédiatement un compte après un changement de rôle ou de mot de passe.
- **Tâche planifiée** : crée sur l'hébergement une tâche (cron) qui lance `php artisan schedule:run` chaque minute. Sans elle, l'effacement automatique des archives de comptes supprimés ne se fait pas.
- **Durée de conservation** : fixe `CONSERVATION_ANNEES` avec la pharmacienne et écris la même durée dans la page « Confidentialité ».
- **Textes juridiques** : confidentialité, conditions et mentions légales sont provisoires : les faire valider avant l'ouverture au public.
- **Fichiers à ne pas envoyer** : `public/hot` (reste de `npm run dev`), `node_modules/`, `.env` du poste, `storage/logs/*.log`, `docs/`, `tests/`.
- **Images** : vérifie qu'aucune image de la page d'accueil, de la présentation ou de la sensibilisation n'est cassée (le dossier `public/manus-storage` n'existe pas dans le projet).
- **Pas encore fait, à décider avant l'ouverture** : vérification de l'adresse e-mail à l'inscription (utile dès qu'il y aura des commandes ou des demandes), règles de conservation du journal.
