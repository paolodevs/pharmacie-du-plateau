<?php

use App\Http\Controllers\AdminCatalogueController;
use App\Http\Controllers\AdminCommandesMielController;
use App\Http\Controllers\AdminPublicationsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\CommandeMielController;
use App\Http\Controllers\ComptesController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemandesController;
use App\Http\Controllers\DemandesProController;
use App\Http\Controllers\HoraireGardeController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\MessagerieClientController;
use App\Http\Controllers\MessagerieNotificationsController;
use App\Http\Controllers\MessagerieProController;
use App\Http\Controllers\MotDePasseController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\PlanningEquipeController;
use App\Http\Controllers\PostesController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\VerificationEmailController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes du site : une ligne = une page (URL -> vue), avec un nom.
|--------------------------------------------------------------------------
| Le nom sert à écrire les liens dans les vues :  {{ route('contact') }}  ->  /contact
| Trois niveaux d'accès :
|   - public            : tout le monde
|   - 'auth'            : toute personne connectée (espace client)
|   - 'auth' + 'role:…' : personnel de la pharmacie (voir les groupes plus bas)
*/

// ---------- Site public ----------
Route::view('/', 'pages.vitrine.index')->name('home');
Route::redirect('/index', '/');

Route::view('/presentation', 'pages.vitrine.presentation')->name('presentation');
Route::get('/catalogue', [ProduitController::class, 'catalogue'])->name('catalogue');
Route::get('/miel', [ProduitController::class, 'miel'])->name('miel');
Route::view('/contact', 'pages.vitrine.contact')->name('contact');
Route::get('/article-prevention', [PublicationController::class, 'articlePrevention'])->name('article-prevention');
Route::get('/sensibilisation', [PublicationController::class, 'index'])->name('sensibilisation');
Route::get('/sensibilisation/{publication:slug}', [PublicationController::class, 'show'])->name('publication.show');
Route::view('/mentions-legales', 'pages.vitrine.mentions-legales')->name('mentions-legales');
Route::view('/confidentialite', 'pages.vitrine.confidentialite')->name('confidentialite');
Route::view('/conditions-utilisation', 'pages.vitrine.conditions')->name('conditions');

// Horaires et gardes (page publique alimentée par le contrôleur)
Route::get('/horaires', [HoraireGardeController::class, 'publique'])->name('horaires');

// ---------- Connexion et inscription ----------
Route::view('/connexion', 'pages.client.connexion')->middleware('guest')->name('login');
Route::view('/inscription', 'pages.client.inscription')->middleware('guest')->name('register');

// Mot de passe oublié : demande du lien -> e-mail -> choix du nouveau mot de passe
Route::get('/mot-de-passe-oublie', [MotDePasseController::class, 'demande'])->middleware('guest')->name('password.request');
Route::post('/mot-de-passe-oublie', [MotDePasseController::class, 'envoyerLien'])->middleware(['guest', 'throttle:5,1'])->name('password.email');
Route::get('/reinitialisation/{token}', [MotDePasseController::class, 'formulaireReinitialisation'])->middleware('guest')->name('password.reset');
Route::post('/reinitialisation', [MotDePasseController::class, 'reinitialiser'])->middleware(['guest', 'throttle:5,1'])->name('password.store');
// Ancienne page du prototype : renvoie vers la nouvelle
Route::get('/reinitialisation', fn () => redirect()->route('password.request'))->name('reinitialisation');
Route::post('/connexion', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1'])->name('login.store');
Route::post('/inscription', [AuthController::class, 'register'])->middleware(['guest', 'throttle:6,1'])->name('register.store');
Route::post('/deconnexion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:client'])->group(function () {
    Route::get('/verifier-email', [VerificationEmailController::class, 'notice'])->name('verification.notice');
    Route::get('/verifier-email/{id}/{hash}', [VerificationEmailController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/verifier-email/renvoyer', [VerificationEmailController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

// Une seule porte d'entrée : le personnel se connecte aussi par /connexion (il est ensuite envoyé vers son espace)
Route::redirect('/connexion-pro', '/connexion', 301)->name('connexion-pro');

// ---------- Pages réservées aux clients connectés ----------
Route::middleware('auth')->group(function () {
    // Changer son mot de passe (tout rôle)
    Route::get('/mot-de-passe', [MotDePasseController::class, 'modifier'])->name('password.edit');
    Route::put('/mot-de-passe', [MotDePasseController::class, 'mettreAJour'])->middleware('throttle:6,1')->name('password.update');

    Route::middleware('client.verified')->group(function () {
        Route::view('/espace-client', 'pages.client.espace-client')->name('espace-client');
        // Mon profil : le client modifie ou supprime lui-même son compte
        Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
        Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
        Route::delete('/profil', [ProfilController::class, 'destroy'])->middleware('throttle:5,1')->name('profil.destroy');
        Route::middleware('role:client')->group(function () {
            Route::get('/mes-commandes', [CommandeMielController::class, 'index'])->name('mes-commandes');
            Route::post('/mes-commandes', [CommandeMielController::class, 'store'])->middleware('throttle:10,1')->name('mes-commandes.store');
        });
        // Demandes (ordonnance / disponibilité d'un produit)
        Route::get('/mes-demandes', [DemandesController::class, 'index'])->name('mes-demandes');
        Route::post('/mes-demandes', [DemandesController::class, 'store'])->middleware('throttle:10,60')->name('mes-demandes.store');
        Route::delete('/mes-demandes/{demande}', [DemandesController::class, 'destroy'])->whereNumber('demande')->name('mes-demandes.destroy');
        Route::middleware('role:client')->group(function () {
            Route::get('/messagerie', [MessagerieClientController::class, 'index'])->name('messagerie');
            Route::post('/messagerie', [MessagerieClientController::class, 'store'])->middleware('throttle:10,60')->name('messagerie.store');
            Route::get('/messagerie/{conversation}', [MessagerieClientController::class, 'show'])->whereNumber('conversation')->name('messagerie.show');
            Route::post('/messagerie/{conversation}/messages', [MessagerieClientController::class, 'storeMessage'])->whereNumber('conversation')->middleware('throttle:10,60')->name('messagerie.messages.store');
            Route::post('/messagerie/{conversation}/cloturer', [MessagerieClientController::class, 'close'])->whereNumber('conversation')->name('messagerie.close');
        });
    });
});
Route::get('/messagerie/notifications', [MessagerieNotificationsController::class, 'index'])
    ->middleware(['auth', 'client.verified', 'throttle:60,1'])
    ->name('messagerie.notifications');

// ---------- Espace professionnel : administratrice et employés ----------
Route::middleware(['auth', 'role:admin,employe'])->group(function () {
    // Mon planning : chaque membre du personnel gère ses propres tâches de la semaine
    Route::get('/mon-planning', [PlanningController::class, 'index'])->name('mon-planning');
    Route::post('/mon-planning', [PlanningController::class, 'store'])->name('planning.store');
    Route::put('/mon-planning/{tache}', [PlanningController::class, 'update'])->whereNumber('tache')->name('planning.update');
    Route::put('/mon-planning/{tache}/terminer', [PlanningController::class, 'terminer'])->whereNumber('tache')->name('planning.terminer');
    Route::delete('/mon-planning/{tache}', [PlanningController::class, 'destroy'])->whereNumber('tache')->name('planning.destroy');

    // Planning de l'équipe : administratrice, ou poste de direction pour les postes qui lui sont accordés (contrôlé dans le contrôleur)
    Route::get('/planning-equipe', [PlanningEquipeController::class, 'index'])->name('planning-equipe');
});

// ---------- Demandes des clients : accès « répondre aux demandes » ----------
Route::middleware(['auth', 'permission:demandes.repondre'])->group(function () {
    Route::get('/file-pro', [DemandesProController::class, 'index'])->name('file-pro');
    Route::get('/file-pro/{demande}', [DemandesProController::class, 'show'])->whereNumber('demande')->name('demandes.show');
    Route::post('/file-pro/{demande}/prendre', [DemandesProController::class, 'prendre'])->whereNumber('demande')->name('demandes.prendre');
    Route::post('/file-pro/{demande}/liberer', [DemandesProController::class, 'liberer'])->whereNumber('demande')->name('demandes.liberer');
    Route::post('/file-pro/{demande}/transfert', [DemandesProController::class, 'transferer'])->whereNumber('demande')->name('demandes.transfert');
    Route::post('/file-pro/{demande}/repondre', [DemandesProController::class, 'repondre'])->whereNumber('demande')->name('demandes.repondre');
    Route::get('/file-pro/{demande}/ordonnance', [DemandesProController::class, 'ordonnance'])->whereNumber('demande')->name('demandes.ordonnance');

    // Anciennes pages de démonstration : renvoient vers la vraie file
    Route::redirect('/detail-pro', '/file-pro')->name('detail-pro');
    Route::redirect('/notifications-pro', '/file-pro')->name('notifications-pro');

    Route::get('/messagerie-pro', [MessagerieProController::class, 'index'])->name('messagerie-pro');
    Route::get('/messagerie-pro/{conversation}', [MessagerieProController::class, 'show'])->whereNumber('conversation')->name('messagerie-pro.show');
    Route::post('/messagerie-pro/{conversation}/prendre', [MessagerieProController::class, 'prendre'])->whereNumber('conversation')->name('messagerie-pro.prendre');
    Route::post('/messagerie-pro/{conversation}/reprendre', [MessagerieProController::class, 'reprendre'])->whereNumber('conversation')->name('messagerie-pro.reprendre');
    Route::post('/messagerie-pro/{conversation}/repondre', [MessagerieProController::class, 'repondre'])->whereNumber('conversation')->middleware('throttle:20,1')->name('messagerie-pro.repondre');
    Route::post('/messagerie-pro/{conversation}/cloturer', [MessagerieProController::class, 'close'])->whereNumber('conversation')->name('messagerie-pro.close');
});
Route::get('/file-pro/alertes', [DemandesProController::class, 'alertes'])
    ->middleware(['auth', 'role:admin,employe', 'throttle:60,1'])
    ->name('demandes.alertes');

// ---------- Gestion : administratrice seulement ----------
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', [DashboardController::class, 'index'])->name('admin');

    // Comptes du personnel (création, rôles, accès, désactivation, suppression, mots de passe)
    Route::get('/admin-comptes', [ComptesController::class, 'index'])->name('admin-comptes');
    Route::post('/admin-comptes', [ComptesController::class, 'store'])->name('comptes.store');
    Route::put('/admin-comptes/{user}/role', [ComptesController::class, 'updateRole'])->name('comptes.role');
    Route::put('/admin-comptes/{user}/acces', [ComptesController::class, 'updateAcces'])->name('comptes.acces');
    Route::put('/admin-comptes/{user}/desactiver', [ComptesController::class, 'desactiver'])->name('comptes.desactiver');
    Route::put('/admin-comptes/{user}/reactiver', [ComptesController::class, 'reactiver'])->name('comptes.reactiver');
    Route::delete('/admin-comptes/{user}', [ComptesController::class, 'supprimer'])->name('comptes.supprimer');
    Route::put('/admin-comptes/{user}/mot-de-passe', [ComptesController::class, 'reinitialiserMotDePasse'])->name('comptes.mot-de-passe');

    // Postes (stagiaire, préparateur…) : étiquettes avec des accès de départ
    Route::get('/admin-postes', [PostesController::class, 'index'])->name('admin-postes');
    Route::post('/admin-postes', [PostesController::class, 'store'])->name('postes.store');
    Route::put('/admin-postes/{poste}', [PostesController::class, 'update'])->name('postes.update');
    Route::delete('/admin-postes/{poste}', [PostesController::class, 'destroy'])->name('postes.destroy');

    // Vérification des tâches du personnel (administratrice seulement)
    Route::put('/planning-equipe/{tache}/verifier', [PlanningEquipeController::class, 'verifier'])->whereNumber('tache')->name('planning.verifier');

    // Clients : consultation réduite, suspension / réactivation seulement
    Route::get('/admin-clients', [ClientsController::class, 'index'])->name('admin-clients');
    Route::put('/admin-clients/{user}/suspendre', [ClientsController::class, 'suspendre'])->name('clients.suspendre');
    Route::put('/admin-clients/{user}/reactiver', [ClientsController::class, 'reactiver'])->name('clients.reactiver');
});

// ---------- Gestion : accès cochés par l'administratrice (l'administratrice passe toujours) ----------
Route::middleware(['auth', 'permission:horaires.gerer'])->group(function () {
    Route::get('/admin-planning', [HoraireGardeController::class, 'index'])->name('admin-planning');
    Route::put('/admin-planning/horaires', [HoraireGardeController::class, 'updateHoraires'])->name('horaires.update');
    Route::post('/admin-planning/gardes', [HoraireGardeController::class, 'storeGarde'])->name('gardes.store');
    Route::post('/admin-planning/gardes/generer', [HoraireGardeController::class, 'genererGardes'])->name('gardes.generer');
    Route::put('/admin-planning/gardes/{garde}', [HoraireGardeController::class, 'updateGarde'])->name('gardes.update');
    Route::delete('/admin-planning/gardes/{garde}', [HoraireGardeController::class, 'destroyGarde'])->name('gardes.destroy');
});
Route::middleware(['auth', 'permission:publications.gerer'])->group(function () {
    Route::get('/admin-publications', [AdminPublicationsController::class, 'index'])->name('admin-publications');
    Route::get('/admin-publications/nouvelle', [AdminPublicationsController::class, 'create'])->name('publications.create');
    Route::post('/admin-publications', [AdminPublicationsController::class, 'store'])->middleware('throttle:30,1')->name('publications.store');
    Route::get('/admin-publications/{publication}/modifier', [AdminPublicationsController::class, 'edit'])->name('publications.edit');
    Route::put('/admin-publications/{publication}', [AdminPublicationsController::class, 'update'])->middleware('throttle:30,1')->name('publications.update');
    Route::put('/admin-publications/{publication}/publier', [AdminPublicationsController::class, 'publier'])->middleware('throttle:30,1')->name('publications.publier');
    Route::put('/admin-publications/{publication}/retirer', [AdminPublicationsController::class, 'retirer'])->middleware('throttle:30,1')->name('publications.retirer');
    Route::put('/admin-publications/{publication}/brouillon', [AdminPublicationsController::class, 'brouillon'])->middleware('throttle:30,1')->name('publications.brouillon');
    Route::delete('/admin-publications/{publication}', [AdminPublicationsController::class, 'destroy'])->middleware('throttle:30,1')->name('publications.destroy');
});
Route::middleware(['auth', 'permission:catalogue.gerer'])->group(function () {
    Route::get('/admin-catalogue', [AdminCatalogueController::class, 'index'])->name('admin-catalogue');
    Route::get('/admin-commandes-miel', [AdminCommandesMielController::class, 'index'])->name('admin-commandes-miel');
    Route::put('/admin-commandes-miel/{commande}/statut', [AdminCommandesMielController::class, 'updateStatus'])->whereNumber('commande')->middleware('throttle:30,1')->name('commandes-miel.statut');
    Route::post('/admin-catalogue/produits', [AdminCatalogueController::class, 'store'])->middleware('throttle:30,1')->name('produits.store');
    Route::put('/admin-catalogue/produits/{produit}', [AdminCatalogueController::class, 'update'])->whereNumber('produit')->middleware('throttle:30,1')->name('produits.update');
    Route::put('/admin-catalogue/produits/{produit}/visibilite', [AdminCatalogueController::class, 'visibilite'])->whereNumber('produit')->middleware('throttle:30,1')->name('produits.visibilite');
    Route::delete('/admin-catalogue/produits/{produit}', [AdminCatalogueController::class, 'destroy'])->whereNumber('produit')->middleware('throttle:30,1')->name('produits.destroy');
});
Route::get('/journal-actions', [JournalController::class, 'index'])->middleware(['auth', 'permission:journal.voir'])->name('journal-actions');

// ---------- Erreurs et anciennes adresses ----------
Route::get('/404', function () {
    return response()->view('pages.erreur.404', [], 404);
});

// Anciennes adresses du prototype : /contact.html -> /contact (redirection permanente)
Route::get('/{page}.html', function (string $page) {
    return redirect($page === 'index' ? '/' : '/'.$page, 301);
})->where('page', '[a-z0-9-]+');

Route::fallback(function () {
    return response()->view('pages.erreur.404', [], 404);
});
