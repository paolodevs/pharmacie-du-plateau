<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientsController;
use App\Http\Controllers\ComptesController;
use App\Http\Controllers\HoraireGardeController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\MotDePasseController;
use App\Http\Controllers\PostesController;
use App\Http\Controllers\ProfilController;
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
Route::view('/catalogue', 'pages.vitrine.catalogue')->name('catalogue');
Route::view('/miel', 'pages.vitrine.miel')->name('miel');
Route::view('/contact', 'pages.vitrine.contact')->name('contact');
Route::view('/article-prevention', 'pages.vitrine.article-prevention')->name('article-prevention');
Route::view('/sensibilisation', 'pages.vitrine.sensibilisation')->name('sensibilisation');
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

// Une seule porte d'entrée : le personnel se connecte aussi par /connexion (il est ensuite envoyé vers son espace)
Route::redirect('/connexion-pro', '/connexion', 301)->name('connexion-pro');

// ---------- Pages réservées aux clients connectés ----------
Route::middleware('auth')->group(function () {
    // Changer son mot de passe (tout rôle)
    Route::get('/mot-de-passe', [MotDePasseController::class, 'modifier'])->name('password.edit');
    Route::put('/mot-de-passe', [MotDePasseController::class, 'mettreAJour'])->middleware('throttle:6,1')->name('password.update');

    Route::view('/espace-client', 'pages.client.espace-client')->name('espace-client');
    // Mon profil : le client modifie ou supprime lui-même son compte
    Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::delete('/profil', [ProfilController::class, 'destroy'])->middleware('throttle:5,1')->name('profil.destroy');
    Route::view('/mes-commandes', 'pages.client.mes-commandes')->name('mes-commandes');
    Route::view('/mes-demandes', 'pages.client.mes-demandes')->name('mes-demandes');
    Route::view('/messagerie', 'pages.client.messagerie')->name('messagerie');
});

// ---------- Espace professionnel : administratrice et employés ----------
Route::middleware(['auth', 'role:admin,employe'])->group(function () {
    Route::view('/file-pro', 'pages.professionnel.file-pro')->name('file-pro');
    Route::view('/detail-pro', 'pages.professionnel.detail-pro')->name('detail-pro');
    Route::view('/notifications-pro', 'pages.professionnel.notifications-pro')->name('notifications-pro');
    Route::view('/transmission-pro', 'pages.professionnel.transmission-pro')->name('transmission-pro');
});

// ---------- Gestion : administratrice seulement ----------
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::view('/admin', 'pages.admin.admin')->name('admin');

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
Route::view('/admin-publications', 'pages.admin.admin-publications')->middleware(['auth', 'permission:publications.gerer'])->name('admin-publications');
Route::view('/admin-catalogue', 'pages.admin.admin-catalogue')->middleware(['auth', 'permission:catalogue.gerer'])->name('admin-catalogue');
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
