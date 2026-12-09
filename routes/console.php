<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chaque jour : anonymise les comptes supprimés dont la durée de conservation est dépassée.
// (Sur l'hébergement, il faut une tâche planifiée qui lance « php artisan schedule:run » chaque minute.)
Schedule::command('comptes:anonymiser')->daily();
