<?php

namespace App\Http\Controllers;

use App\Models\Demande;
use App\Models\Garde;
use App\Models\JournalAction;
use App\Models\TachePlanning;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $aujourdhui = today();
        $demain = $aujourdhui->copy()->addDay();
        $debutSemaine = $aujourdhui->copy()->startOfWeek(CarbonInterface::MONDAY);
        $debutSemaineSuivante = $debutSemaine->copy()->addWeek();
        $tachesSemaine = TachePlanning::query()
            ->where('date', '>=', $debutSemaine->toDateString())
            ->where('date', '<', $debutSemaineSuivante->toDateString());

        $garde = Garde::query()
            ->select(['id', 'debut', 'fin'])
            ->where('fin', '>=', $aujourdhui->toDateString())
            ->orderBy('debut')
            ->orderBy('id')
            ->first();

        $prochaineGarde = $garde === null ? null : [
            'debut' => $garde->debut,
            'fin' => $garde->fin,
            'enCours' => $garde->debut->lessThanOrEqualTo($aujourdhui),
        ];

        $actions = JournalAction::query()
            ->select(['id', 'action', 'auteur', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('pages.admin.admin', [
            'nouvelles' => Demande::query()->where('statut', 'nouvelle')->count(),
            'en_cours' => Demande::query()->where('statut', 'en_cours')->count(),
            'traitees_semaine' => Demande::query()
                ->where('statut', 'traitee')
                ->where('traitee_le', '>=', $debutSemaine->toDateTimeString())
                ->where('traitee_le', '<', $debutSemaineSuivante->toDateTimeString())
                ->count(),
            'traitees_aujourdhui' => Demande::query()
                ->where('statut', 'traitee')
                ->where('traitee_le', '>=', $aujourdhui->toDateTimeString())
                ->where('traitee_le', '<', $demain->toDateTimeString())
                ->count(),
            'clients_actifs' => User::query()
                ->where('role', 'client')
                ->where('actif', true)
                ->whereNull('supprime_le')
                ->count(),
            'personnel_actif' => User::query()
                ->whereIn('role', ['admin', 'employe'])
                ->where('actif', true)
                ->count(),
            'taches_total' => (clone $tachesSemaine)->count(),
            'taches_terminees' => (clone $tachesSemaine)->whereNotNull('terminee_le')->count(),
            'taches_verifiees' => (clone $tachesSemaine)->whereNotNull('verifiee_le')->count(),
            'prochaineGarde' => $prochaineGarde,
            'actions' => $actions,
        ]);
    }
}
