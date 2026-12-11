# Liste de mise en ligne : Pharmacie du Plateau

À faire dans l'ordre, sur le serveur d'hébergement.

PHP 8.4 est conseillé.

## 1. Fichier .env du serveur (jamais envoyé sur GitHub, jamais partagé)
    APP_ENV=production
    APP_DEBUG=false            # sinon les erreurs montrent des détails internes
    APP_URL=https://adresse-reelle-du-site
    APP_LOCALE=fr
    APP_FALLBACK_LOCALE=fr
    APP_FAKER_LOCALE=fr_FR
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
- **Tâche planifiée** : configure le cron `* * * * * php artisan schedule:run`. Il déclenche chaque jour `demandes:purger`, `comptes:anonymiser` et `journal:purger`.
- **E-mail** : configure un serveur SMTP fonctionnel et vérifie l’envoi des liens de réinitialisation de mot de passe.
- **Sécurité web** : `APP_DEBUG=false`, HTTPS actif et `SESSION_SECURE_COOKIE=true` en production.
- **Fichiers privés** : `storage/app/private` ne doit pas être exposé par le serveur web; seul `public/` est la racine publique.
- **Durées provisoires à valider avec la pharmacienne** : ordonnance non traitée, 7 jours (`ORDONNANCE_JOURS`); demandes, 12 mois (`DEMANDES_CONSERVATION_MOIS`); journal, 12 mois (`JOURNAL_CONSERVATION_MOIS`); identité archivée, 5 ans (`CONSERVATION_ANNEES`). Reporter les durées confirmées dans la page « Confidentialité ».
- **Personnel** : pour un compte du personnel, `email_verified_at` signifie que l’adresse a été validée par l’administratrice.
- **Textes juridiques** : confidentialité, conditions et mentions légales sont provisoires : les faire valider avant l'ouverture au public.
- **Fichiers à ne pas envoyer** : `public/hot` (reste de `npm run dev`), `node_modules/`, `.env` du poste, `storage/logs/*.log`, `docs/`, `tests/`.
- **Images** : vérifie que les images référencées par les pages publiques existent sous `public/assets/images`.
