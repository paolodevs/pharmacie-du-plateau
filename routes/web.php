<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HoraireGardeController;
use App\Http\Controllers\AuthController;

/* Les URL historiques en  sont conservées pour les liens du prototype. */
$pages = [
    'index' => 'pages.vitrine.index',
    'presentation' => 'pages.vitrine.presentation',
    'horaires' => 'pages.vitrine.horaires',
    'catalogue' => 'pages.vitrine.catalogue',
    'miel' => 'pages.vitrine.miel',
    'contact' => 'pages.vitrine.contact',
    'article-prevention' => 'pages.vitrine.article-prevention',
    'sensibilisation' => 'pages.vitrine.sensibilisation',
    'mentions-legales' => 'pages.vitrine.mentions-legales',
    'confidentialite' => 'pages.vitrine.confidentialite',
    'connexion' => 'pages.client.connexion',
    'inscription' => 'pages.client.inscription',
    'reinitialisation' => 'pages.client.reinitialisation',
    'espace-client' => 'pages.client.espace-client',
    'profil' => 'pages.client.profil',
    'mes-commandes' => 'pages.client.mes-commandes',
    'mes-demandes' => 'pages.client.mes-demandes',
    'messagerie' => 'pages.client.messagerie',
    'connexion-pro' => 'pages.professionnel.connexion-pro',
    'detail-pro' => 'pages.professionnel.detail-pro',
    'file-pro' => 'pages.professionnel.file-pro',
    'notifications-pro' => 'pages.professionnel.notifications-pro',
    'transmission-pro' => 'pages.professionnel.transmission-pro',
    'admin' => 'pages.admin.admin',
    'admin-catalogue' => 'pages.admin.admin-catalogue',
    'admin-comptes' => 'pages.admin.admin-comptes',
    'admin-planning' => 'pages.admin.admin-planning',
    'admin-publications' => 'pages.admin.admin-publications',
    'journal-actions' => 'pages.admin.journal-actions'
];

Route::view('/', 'pages.vitrine.index')->name('home');
Route::redirect('/index', '/');

Route::get('/404', function () {
    return response()->view('pages.erreur.404', [], 404);
});

Route::get('/admin-planning', [HoraireGardeController::class, 'index']);
Route::post('/admin-planning/gardes', [HoraireGardeController::class, 'storeGarde'])->name('gardes.store');
Route::post('/admin-planning/gardes/generer', [HoraireGardeController::class, 'genererGardes'])->name('gardes.generer');
Route::put('/admin-planning/gardes/{garde}', [HoraireGardeController::class, 'updateGarde'])->name('gardes.update');
Route::delete('/admin-planning/gardes/{garde}', [HoraireGardeController::class, 'destroyGarde'])->name('gardes.destroy');
Route::get('/horaires', [HoraireGardeController::class, 'publique']);

// Connexion et inscription des clients
Route::view('/connexion', 'pages.client.connexion')->middleware('guest')->name('login');
Route::view('/inscription', 'pages.client.inscription')->middleware('guest');
Route::post('/connexion', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1'])->name('login.store');
Route::post('/inscription', [AuthController::class, 'register'])->middleware('guest')->name('register.store');
Route::post('/deconnexion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Pages réservées aux clients connectés
Route::middleware('auth')->group(function () {
    Route::view('/espace-client', 'pages.client.espace-client');
    Route::view('/profil', 'pages.client.profil');
    Route::view('/mes-commandes', 'pages.client.mes-commandes');
    Route::view('/mes-demandes', 'pages.client.mes-demandes');
    Route::view('/messagerie', 'pages.client.messagerie');
});

Route::get('/{page}', function (string $page) use ($pages) {
    abort_unless(isset($pages[$page]), 404);
    return view($pages[$page]);
})->where('page', '[a-z0-9-]+');

Route::fallback(function () {
    return response()->view('pages.erreur.404', [], 404);
});
