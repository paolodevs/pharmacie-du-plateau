# Rapport d’essai navigateur — Phase 2

Essais réalisés dans le navigateur VS Code sur `http://localhost:8000`. Temps approximatifs relevés jusqu’à `DOMContentLoaded`; le serveur de développement mono-processus avec le mode essai actif n’est pas représentatif de la production. Aucun mot de passe n’est consigné.

## Résumé

- **Fonctionne :** parcours publics principaux, demandes client et traitement professionnel, contrôle d’accès administrateur, gestion des contenus et de l’équipe.
- **Problèmes observés :** changement de mot de passe client incohérent, pages de gestion accessibles à la pharmacienne selon les permissions actuelles, produit miel de test absent de `/miel`.
- **Scénarios croisés :** prise en charge et réponse, tâche vérifiée visible par la direction, retrait/restauration d’un droit, désactivation avec refus à la requête suivante et publication/retrait vérifiés.
- **Non vérifié :** profil/changement de mot de passe administrateur, délai exact de l’alerte, affichage mobile comparatif et contenu du courriel de réinitialisation (journal non lu).
- **Limites :** mesures approximatives sur serveur de développement; aucune vérification directe MySQL ni test automatisé, et aucune correction effectuée.

## Visiteur — terminé

| Page / action | État | URL | Temps approximatif |
|---|---|---|---|
| Accueil, images, horaires et prochaine garde du pied de page | Fonctionne; les images sont présentes. Le pied de page affichait d’abord « Horaires à venir », puis des horaires après les premières navigations; aucune garde programmée. | `/` | Moyen, ~3 s |
| Présentation | Fonctionne | `/presentation` | Rapide, ~1,6 s |
| Horaires | Fonctionne | `/horaires` | Rapide, ~1,4 s |
| Catalogue, sans achat | Fonctionne; aucun panier, achat ni formulaire | `/catalogue` | Rapide, ~1,5 s |
| Miel, sans achat | Fonctionne; aucun panier, achat ni formulaire | `/miel` | Rapide, ~1,5 s |
| Sensibilisation et pagination | Liste et article accessibles; 4 articles, donc aucun contrôle de pagination affiché. `?page=2` répond aussi. | `/sensibilisation`, `/sensibilisation?page=2` | Rapide, ~1,3–1,5 s |
| Contact | Fonctionne; coordonnées visibles, aucun formulaire | `/contact` | Rapide, ~1,3 s |
| Mentions légales | Fonctionne; contenu indique que des mentions restent à compléter/valider | `/mentions-legales` | Rapide, ~1,4 s |
| Confidentialité | Fonctionne | `/confidentialite` | Rapide, ~1,3 s |
| Conditions | Fonctionne; le texte est explicitement provisoire | `/conditions-utilisation` | Moyen, ~1,8 s |
| URL inexistante | Fonctionne; réponse 404 et page en français | `/url-inexistante-test` | Rapide, ~1,5 s |
| Ancienne route article | Redirection vers l’article correspondant, qui s’affiche | `/article-prevention` | Moyen, ~2,2 s |
| Messagerie et admin, visiteur | Redirigés vers la connexion | `/messagerie`, `/admin` | Moyen, ~2–2,3 s |
| Inscription sans consentement | Le navigateur bloque la soumission par champ requis; aucune erreur française de validation serveur n’a été observée | `/inscription` | Non mesuré séparément |
| Connexion avec mauvais mot de passe | Refusée; message en français « Adresse e-mail ou mot de passe incorrect, ou compte désactivé. » | `/connexion` | Non mesuré séparément |
| Mot de passe oublié | Message générique en français affiché; aucune lecture des journaux effectuée | `/mot-de-passe-oublie` | Non mesuré séparément |

**Console :** aucune exception JavaScript de page observée. Une erreur générique de ressource HTTP 404 est apparue une fois lors du premier passage; aucune URL fautive n’a pu être déterminée et l’erreur ne s’est pas reproduite dans le passage suivant. Aucun texte « Â », « Ã » ou « â€ » détecté dans le contenu relevé.

## Client — terminé

| Page / action | État | URL | Temps approximatif |
|---|---|---|---|
| Première connexion et changement du mot de passe provisoire | Parcours initial antérieurement observé comme effectué, mais vérification croisée incohérente : sur `127.0.0.1`, l’ancien mot de passe a permis une connexion, le nouveau n’a pas permis de connexion et le formulaire de changement a ensuite refusé l’ancien comme mot de passe actuel. Le changement effectif reste à vérifier; ne pas considérer cette étape comme validée. | `/connexion`, `/mot-de-passe` | Non mesuré séparément |
| Profil : changement du nom | Fonctionne; nom de test modifié en `TEST Cliente Phase 2`. | `/profil` | Non mesuré séparément |
| Profil : changement d’adresse e-mail sans mot de passe | Refusé avec message en français; aucun changement d’e-mail enregistré. | `/profil` | Non mesuré séparément |
| Demande de disponibilité | Fonctionne; demande `TEST demande disponibilité, vérifier la réponse de la pharmacie.` enregistrée et affichée « Reçue », puis le statut, la réponse et l’état « Traitée » se sont affichés après intervention de la pharmacienne. | `/mes-demandes` | Non mesuré séparément |
| Demande de test pour mesurer l’alerte | Une quatrième demande `TEST alerte temps Phase 2` a été créée en session client simultanée et traitée par la pharmacienne afin de ne pas laisser une demande ouverte. | `/mes-demandes` | Non mesuré séparément |
| Ordonnance sans consentement | Refusée en français; aucun téléversement accepté pour cette tentative. | `/mes-demandes` | Non mesuré séparément |
| Ordonnance avec consentement et fichier fictif | Fonctionne; demande de test affichée comme « Reçue » et indique qu’une ordonnance est jointe. Le fichier utilisé était un PNG fictif hors dépôt. Après réponse professionnelle, le client voit « Ordonnance supprimée le… » et l’accès direct au fichier est refusé. | `/mes-demandes` | Non mesuré séparément |
| Demande vide | Refusée avec le message français « Joignez votre ordonnance ou écrivez les médicaments demandés. » | `/mes-demandes` | Non mesuré séparément |
| Retrait d’une demande de test supplémentaire | Fonctionne; confirmation navigateur acceptée, message « Votre demande a été retirée. » et demande de test absente de la liste. | `/mes-demandes` | Non mesuré séparément |
| Mes commandes | Redirige vers la connexion, y compris lors d’un nouvel essai. Fonctionnement non confirmé; à investiguer. | `/mes-commandes` | Moyen, ~4 s |
| Messagerie | Redirige vers `/mes-demandes`, comme attendu pour un client. | `/messagerie` | Moyen, ~4 s |
| Accès direct client aux pages professionnelles et administratives | Accès refusé par page 403 en français pour les quatre URL vérifiées. Les erreurs 403 de ressources correspondantes apparaissent dans la console, cohérentes avec ces refus. | `/admin`, `/file-pro`, `/admin-comptes`, `/mon-planning` | ~1,9–2,1 s par page |

Le compte client n’a pas été supprimé. Aucune adresse e-mail ni mot de passe n’est consigné ici.

## Pharmacienne — terminé, parcours principal vérifié

| Page / action | État | URL | Temps approximatif |
|---|---|---|---|
| Première connexion et changement du mot de passe provisoire | Fonctionne; une page dédiée annonce que le mot de passe provisoire est obligatoire, le changement a été accepté et le message « Votre nouveau mot de passe est enregistré. » est en français. | `/connexion`, `/mot-de-passe` | ~5 s pour la page de connexion, action non isolée |
| Menu professionnel | Affiche Mon planning, Demandes et Gestion. La navigation de gestion montre aussi Horaires & gardes, Publications, Miel & catalogue et Journal d’actions. | Toutes pages authentifiées | Non mesuré séparément |
| File des demandes et alerte | Deux demandes client apparaissaient dans la file après connexion. Une boîte de dialogue « 2 demandes attendent une réponse » s’est affichée (classe observée `alerte-demandes`). Lors d’un essai simultané, la nouvelle demande était visible dans une boîte d’alerte après une attente de contrôle de 12 s; l’instant exact d’apparition n’a pas été échantillonné, donc le seuil de 10 s n’est pas confirmé. | `/file-pro` | ~5 s à l’ouverture; alerte présente au contrôle à 12 s |
| Demande de disponibilité : ouverture, prise en charge, libération, reprise et réponse | Fonctionne; les états « En cours de traitement », libération et « Traitée » se sont affichés. Une réponse vide n’a pas déclenché de traitement; le formulaire est resté affiché sans message d’erreur visible. Une réponse `TEST` a ensuite été publiée. | `/file-pro/1` | ~2–5 s par action, approximatif |
| Demande avec ordonnance fictive | La page indique que le fichier est inaccessible avant prise en charge; après prise en charge, le lien « Voir l’ordonnance » apparaît et le PNG fictif s’ouvre. Après réponse, la page client affiche « Ordonnance supprimée le… » et la route fichier est refusée. Le client obtient aussi 403 en accès direct. | `/file-pro/2`, `/file-pro/2/ordonnance` | ~2–5 s |
| Planning personnel : ajout, modification, terminer, rouvrir, suppression | Fonctionne sur des tâches `TEST`. Une tâche conservée est terminée pour vérification administratrice; une seconde tâche de test a été supprimée avec confirmation. | `/mon-planning` | ~2–4 s par action, approximatif |
| Accès direct aux pages sensibles | 403 en français : `/admin`, `/admin-comptes`, `/admin-postes`, `/admin-clients`, `/planning-equipe`. En revanche, contrairement à l’attendu du scénario, `/admin-planning`, `/admin-publications`, `/admin-catalogue` et `/journal-actions` s’ouvrent et figurent dans son menu. | URL indiquées | ~2,4–5,9 s |
| Journal des actions | Accessible à ce compte; les entrées observées ne contiennent ni e-mail ni contenu des demandes, mais consignent les actions de traitement. | `/journal-actions` | ~4,6 s |

Le parcours d’ajout/édition/achèvement/réouverture/suppression des tâches a été testé. La tâche marquée `TEST tâche planning Phase 2 modifiée` demeure terminée afin d’être vérifiée par l’administratrice.

## Direction — terminé

| Page / action | État | URL | Temps approximatif |
|---|---|---|---|
| Première connexion et changement du mot de passe provisoire | Fonctionne; le formulaire a signalé le caractère provisoire, le changement a été accepté et le succès était affiché en français. | `/connexion`, `/mot-de-passe` | Non mesuré séparément |
| Menu | Affiche Mon planning, Planning de l’équipe et Horaires & gardes. L’identité de direction est visible dans le panneau de gestion. | `/planning-equipe` | Non mesuré séparément |
| Planning d’équipe | S’ouvre et affiche une tâche de la pharmacienne titulaire; après vérification par l’administratrice, la tâche test est affichée « Vérifiée par Aminata Essai Admin ». Il n’y avait pas de contrôle « vérifier » sur cette page, donc l’interdiction d’action de vérification ne peut pas être validée par l’interface. | `/planning-equipe` | Chargement lent, ~10 s observés lors du premier passage; contrôle final non mesuré séparément |
| Mon planning | S’ouvre; aucune tâche personnelle n’est enregistrée pour cette semaine. | `/mon-planning` | Non mesuré séparément |
| Accès direct aux pages administratives | 403 en français pour `/admin`, `/admin-comptes`, `/admin-postes`, `/admin-clients`, `/admin-publications`, `/admin-catalogue` et `/journal-actions`. `/admin-planning` s’ouvre et apparaît dans le menu; cette permission de gestion des horaires/gardes est à confirmer comme autorisée pour ce poste. | URL indiquées | Plusieurs chargements lents, environ 6–10 s |

## Administratrice — terminé

| Page / action | État | URL | Temps approximatif |
|---|---|---|---|
| Première connexion et changement du mot de passe provisoire | Parcours effectué; aucun mot de passe n’est consigné. Le relevé disponible ne permet pas de confirmer séparément le texte exact du message de succès. | `/connexion`, `/mot-de-passe` | Non mesuré séparément |
| Tableau de bord | Fonctionne. Indicateurs affichés : 0 nouvelle demande, 0 en cours, 3 traitées aujourd’hui et cette semaine, 1 client actif, 3 membres du personnel actifs, 1 tâche cette semaine dont 1 terminée et vérifiée. Ces valeurs concordent avec les demandes traitées et la tâche de test présentes à la fin de l’essai. Aucun nom de client ni texte de demande n’est affiché. Les cartes observées sont des liens vers les files et pages correspondantes. | `/admin` | Non mesuré séparément |
| Comptes professionnels | Fonctionne : création d’un compte employé `TEST`, changement temporaire de rôle puis retour au rôle initial, ajout puis retrait d’un accès, désactivation, réactivation et réinitialisation du mot de passe. Le compte test a été désactivé puis supprimé après les essais; les comptes administratrice, pharmacienne et direction restent présents. | `/admin-comptes` | Non mesuré séparément |
| Clients | Le compte client fictif a été suspendu puis réactivé; il n’a pas été supprimé. L’interface ne propose pas d’autres opérations sur ce compte dans le parcours observé. | `/admin-clients` | Non mesuré séparément |
| Postes | Fonctionne : un poste `TEST` a été créé, modifié puis supprimé. | `/admin-postes` | Non mesuré séparément |
| Planning d’équipe | Fonctionne : l’administratrice a marqué comme vérifiée la tâche terminée `TEST tâche planning Phase 2 modifiée`. Elle demeure visible comme vérifiée dans le planning d’équipe. | `/planning-equipe` | Non mesuré séparément |
| Horaires | Fonctionne après une première restauration qui n’a pas persisté comme attendu : l’ouverture du lundi a été remise à 08:00, puis confirmée à 08:00 après une nouvelle sauvegarde et un rechargement. | `/admin-planning` | Non mesuré séparément |
| Gardes | Fonctionne : création, modification et génération d’une série de gardes de test; les gardes de test ont ensuite été supprimées. | `/admin-planning` | Non mesuré séparément |
| Publications | Fonctionne : publication `TEST` créée, modifiée, publiée et rendue visible publiquement, puis retirée, remise en brouillon et supprimée. L’interface ne permet pas de supprimer directement une publication publiée. | `/admin-publications`, `/sensibilisation` | Non mesuré séparément |
| Catalogue et miel | Fonctionne pour le catalogue : un produit test a été créé, modifié, masqué, constaté absent de `/catalogue`, puis supprimé. Un produit miel test a aussi été créé, modifié, masqué et supprimé; il n’était pas visible sur `/miel` pendant l’essai, dont le contenu semble fixe. | `/admin-catalogue`, `/catalogue`, `/miel` | Non mesuré séparément |
| Journal d’actions | Les actions administratives récentes sont visibles. Dans les entrées consultées, aucun e-mail ni texte de demande n’a été relevé. | `/journal-actions` | Non mesuré séparément |
| Profil et changement de mot de passe | Non vérifiés séparément dans le relevé navigateur disponible. | `/profil`, `/mot-de-passe` | À vérifier |
| Déconnexion | Le bouton « Se déconnecter » a ramené l’administratrice à l’accueil public; la session de direction a également été fermée et ramenée à l’accueil. L’outil a signalé un délai d’attente de navigation après le clic, mais la destination finale était bien l’accueil. | Navigation de gestion / espace professionnel | Non mesuré séparément |

## Scénarios croisés — terminés, avec limites indiquées

| Scénario | Résultat observé |
|---|---|
| 1. Demande client → alerte → prise en charge → état client → réponse → suppression de l’ordonnance | Les deux sessions ont été ouvertes simultanément (`localhost` pharmacienne, `127.0.0.1` client). Le client a vu la réponse et l’état « Traitée »; pour l’ordonnance, la page cliente affiche « Ordonnance supprimée le… ». L’accès direct client au fichier a répondu 403. Pour une nouvelle demande simultanée, l’alerte était présente lors du contrôle à 12 s; l’instant exact d’apparition reste inconnu, donc le seuil d’environ 10 s n’est pas certifié. La demande additionnelle de mesure a été traitée. |
| 2. Tâche employé → vérification administratrice → visibilité direction | La tâche `TEST tâche planning Phase 2 modifiée` a été créée, modifiée, terminée puis rouverte par la pharmacienne et marquée terminée de nouveau. L’administratrice l’a vérifiée; la direction la voit ensuite sous « Pharmacienne titulaire » avec la mention « Vérifiée par Aminata Essai Admin ». |
| 3. Retrait d’un droit → menu et URL directe | Le droit catalogue a été retiré temporairement à la pharmacienne : `/admin-catalogue` a répondu 403 en français. Après restauration du droit, l’accès est revenu et « Miel & catalogue » était de nouveau visible dans sa navigation. |
| 4. Désactivation d’un compte → requête suivante | L’administratrice a désactivé le compte de la pharmacienne. À sa requête suivante vers `/file-pro`, l’ancienne session a été redirigée vers `/connexion`; une réponse 401 est apparue dans la console, cohérente avec l’expiration/refus de la session. L’administratrice a ensuite réactivé le compte et le message de succès français a été affiché. |
| 5. Publication → retrait | La publication `TEST` a été observée sur la page publique après publication, puis elle a disparu du site après retrait. Elle a été remise en brouillon puis supprimée. |

## Problèmes observés

| Classe | Action et résultat obtenu | Attendu | URL | Cause probable, sans correction |
|---|---|---|---|---|
| Cosmétique / à vérifier | Une ressource a répondu 404 dans la console une fois; URL non identifiée et non reproduite ensuite. | Aucune ressource en erreur | Pages visitées | Favicon ou asset référencé par un layout; à isoler si reproductible. |
| Gênant / à vérifier | Le pied de page indiquait d’abord « Horaires à venir », puis affichait les horaires lors de navigations suivantes. | Horaires cohérents dès le premier affichage | `/` et pages publiques | Données initiales de la base d’essai ou état qui a changé pendant le parcours; non confirmé. |
| Bloquant / à vérifier | Sur une session propre `127.0.0.1`, l’ancien mot de passe client a permis une connexion. Une tentative de connexion avec le mot de passe choisi a échoué et, ensuite, le formulaire de changement a indiqué que l’ancien mot de passe était incorrect. L’état du mot de passe reste incohérent et le changement client n’est pas validé. | Changement obligatoire accepté avec confirmation française, puis connexion avec le nouveau mot de passe et refus de l’ancien | `/connexion`, `/mot-de-passe` | État d’authentification / mot de passe du compte client à retester; aucune cause confirmée. |
| Gênant / autorisation à confirmer | La pharmacienne peut ouvrir les pages Horaires & gardes, Publications, Catalogue et Journal; elles figurent aussi dans sa navigation de gestion, alors que le parcours de test les attendait refusées selon ses droits. | Refus 403 si ces fonctions ne sont pas accordées au poste | `/admin-planning`, `/admin-publications`, `/admin-catalogue`, `/journal-actions` | Permissions du compte fictif ou attendu du scénario à confirmer. |
| Gênant / à vérifier | Le premier retour à l’horaire du lundi affichait 08:00, mais un chargement ultérieur a de nouveau montré 08:15. Une seconde sauvegarde suivie d’un rechargement a confirmé 08:00. | Une seule sauvegarde persistante et cohérente | `/admin-planning` | Persistance ou rafraîchissement de l’état du formulaire; l’anomalie ne s’est pas reproduite après la seconde sauvegarde. |
| Gênant / à vérifier | Le produit miel de test n’était pas affiché sur `/miel` malgré sa création; le contenu visible semblait fixe. | Produit actif affiché sur la page correspondante si cette page est censée être alimentée par le catalogue | `/miel`, `/admin-catalogue` | Liaison entre le type de produit et la page miel; observation limitée à ce test. |

## Non vérifié

- Le profil et le changement de mot de passe de l’administratrice.
- La modification effective du mot de passe client; les observations sur ancienne/nouvelle valeurs sont contradictoires.
- Le délai précis de l’alerte après une nouvelle demande; elle était visible après 12 s d’attente de contrôle, mais son instant d’apparition n’a pas été chronométré finement.
- Le test explicite d’une tentative de direction pour vérifier une tâche; aucun contrôle de vérification n’est proposé dans son interface.
- Les erreurs serveur détaillées pour consentement/formulaires; le navigateur a bloqué l’inscription incomplète avant envoi.
- Le contenu du courriel de réinitialisation : conformément à la consigne, aucun fichier de log n’a été lu.
- Les performances de production et le rendu mobile comparatif. Deux sessions distinctes ont bien été utilisées sur `localhost` et `127.0.0.1`.
- Les données MySQL; aucune opération directe sur la base n’a été faite.
