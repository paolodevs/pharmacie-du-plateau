# Étape 7 : planning des employés + fréquence des gardes

Ce zip contient aussi les étapes 5 et 6 : on peut l'extraire seul (il remplace les précédents).

## Planning des employés
- **Mon planning** (`/mon-planning`, tout le personnel) : chaque personne ajoute ses tâches par jour, navigue de semaine en semaine, modifie ou supprime une tâche *à faire*, et clique **« Tâche terminée »** (bouton « Rouvrir » tant que l'administratrice n'a pas vérifié). On ne voit et ne touche que **ses** tâches.
- **Planning de l'équipe** (`/planning-equipe`) :
  - l'**administratrice** voit tout le personnel actif et peut **« Marquer comme vérifiée »** une tâche terminée (ou annuler la vérification). La vérification est inscrite au journal, sans le titre de la tâche ;
  - un **poste de direction** (pharmacienne titulaire, responsable du personnel…) voit **seulement les postes que l'administratrice lui a cochés** (menu Comptes → Poste et accès). Il ne vérifie pas ;
  - tout autre employé : accès refusé.
- Menus : « Mon planning » et « Demandes » apparaissent dans l'en-tête du site pour le personnel ; « Équipe » dans le menu de gestion.
- Une tâche vérifiée est figée. Si un compte est supprimé, ses tâches aussi.

## Fréquence des gardes modifiable
À chaque génération, l'administratrice choisit **l'intervalle (en semaines)** et **la durée (en jours)**. Par défaut : 7 jours toutes les 3 semaines (comme avant). Contrôles : intervalle 1–12, durée 1–14, et durée ≤ intervalle × 7 (sinon la garde se chevaucherait). Le journal garde les valeurs choisies.

### Modification de la vue (à faire à la main, 1 minute)
Dans `resources/views/pages/admin/admin-planning.blade.php`, repérer le formulaire qui envoie vers `route('gardes.generer')` et ajouter, juste après le bloc `<div class="field-grid">…</div>` existant (avant le bouton « Générer »), ceci :

```blade
<div class="field-grid">
  <div class="field"><label for="gen-intervalle">Une garde toutes les … semaines</label><input id="gen-intervalle" type="number" name="intervalle_semaines" min="1" max="12" value="3" required></div>
  <div class="field"><label for="gen-duree">Durée de chaque garde (jours)</label><input id="gen-duree" type="number" name="duree_jours" min="1" max="14" value="7" required></div>
</div>
```
Et remplacer le titre « Générer les gardes (une semaine toutes les 3 semaines) » par « Générer les gardes », ainsi que la phrase « de 3 semaines en 3 semaines » par « selon l'intervalle choisi ». (Sans cette modification, ça continue de marcher avec les valeurs par défaut.)

## Installation (une commande à la fois)
1. Extraire le zip dans le projet (remplacer).
2. Layouts (si ce n'est pas déjà fait à l'étape 6) : `@include('partials.alerte-demandes')` avant `</body>` dans `layouts/app.blade.php` et `layouts/admin.blade.php`, et le lien « Gestion » vers `route(auth()->user()->accueilGestion() ?? 'home')`.
3. `php artisan migrate`
4. `php artisan db:seed --class=PosteSeeder`
5. `php artisan test`

## Essai dans le navigateur
1. Connecté en employé : « Mon planning » → ajouter 2 tâches, en terminer une.
2. Connecté en administratrice : « Planning de l'équipe » → la tâche terminée apparaît → « Marquer comme vérifiée ».
3. Employé : la tâche vérifiée n'a plus de boutons.
4. Responsable du personnel : voir seulement les postes cochés pour lui/elle.
5. Horaires & gardes : générer 3 gardes de 3 jours toutes les 2 semaines.
