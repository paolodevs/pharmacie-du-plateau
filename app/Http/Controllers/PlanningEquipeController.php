<?php

namespace App\Http\Controllers;

use App\Models\JournalAction;
use App\Models\TachePlanning;
use Illuminate\Http\Request;

/**
 * Planning de l'équipe.
 *  - Administratrice : voit tout le personnel et peut marquer les tâches « vérifiées ».
 *  - Poste de direction : voit seulement les postes que l'administratrice a cochés pour elle/lui ; ne vérifie pas.
 *  - Les autres : aucun accès.
 */
class PlanningEquipeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->peutVoirPlanningEquipe(), 403);

        $lundi = TachePlanning::lundiDe($request->query('semaine'));

        $personnes = $user->personnelDontLePlanningEstVisible()->with('poste:id,nom')->orderBy('name')->get();

        $taches = TachePlanning::whereIn('user_id', $personnes->pluck('id'))
            ->whereBetween('date', [$lundi->toDateString(), $lundi->copy()->addDays(6)->toDateString()])
            ->with('verifieePar:id,name')
            ->orderBy('date')->orderBy('id')
            ->get()
            ->groupBy('user_id');

        return view('pages.admin.planning-equipe', [
            'lundi' => $lundi,
            'personnes' => $personnes,
            'taches' => $taches,
            'peutVerifier' => $user->isAdmin(),
        ]);
    }

    /** Réservé à l'administratrice (voir routes) : « j'ai vérifié que ce travail a bien été fait ». */
    public function verifier(Request $request, TachePlanning $tache)
    {
        if (! $tache->estTerminee()) {
            return back()->withErrors(['tache' => 'Cette tâche n’est pas marquée comme terminée.']);
        }

        if ($tache->estVerifiee()) {
            $tache->forceFill(['verifiee_par_id' => null, 'verifiee_le' => null])->save();

            return back()->with('status', 'Vérification annulée.');
        }

        $tache->forceFill(['verifiee_par_id' => $request->user()->id, 'verifiee_le' => now()])->save();
        JournalAction::enregistrer('planning.verifiee', $tache); // sans le titre de la tâche

        return back()->with('status', 'Tâche vérifiée.');
    }
}
