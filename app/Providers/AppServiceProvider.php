<?php

namespace App\Providers;

use App\Models\ComptesArchive;
use App\Models\Demande;
use App\Models\Garde;
use App\Models\Horaire;
use App\Models\JournalAction;
use App\Models\Poste;
use App\Models\Produit;
use App\Models\Publication;
use App\Models\TachePlanning;
use App\Models\User;
use App\Observers\EssaiModeleObserver;
use App\View\Composers\HorairesComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['partials.footer', 'pages.vitrine.index'], HorairesComposer::class);

        foreach ([
            User::class,
            Demande::class,
            TachePlanning::class,
            Publication::class,
            Produit::class,
            Poste::class,
            Horaire::class,
            Garde::class,
            JournalAction::class,
            ComptesArchive::class,
        ] as $model) {
            $model::observe(EssaiModeleObserver::class);
        }
    }
}
