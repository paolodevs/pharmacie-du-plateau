<?php

namespace App\Http\Controllers;

use App\Models\TachePlanning;
use Illuminate\Http\Request;

/** Mon planning : chaque membre du personnel gère SES tâches de la semaine (jamais celles d'un autre). */
class PlanningController extends Controller
{
    public function index(Request $request)
    {
        $lundi = TachePlanning::lundiDe($request->query('semaine'));

        $taches = TachePlanning::where('user_id', $request->user()->id)
            ->whereBetween('date', [$lundi->toDateString(), $lundi->copy()->addDays(6)->toDateString()])
            ->with('verifieePar:id,name')
            ->orderBy('date')->orderBy('id')
            ->get();

        return view('pages.professionnel.mon-planning', [
            'lundi' => $lundi,
            'parJour' => $taches->groupBy(fn (TachePlanning $t) => $t->date->toDateString()),
            'total' => $taches->count(),
            'faites' => $taches->filter->estTerminee()->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->valider($request);

        TachePlanning::create(['user_id' => $request->user()->id, 'date' => $data['date'], 'titre' => $data['titre']]);

        return back()->with('status', 'Tâche ajoutée.');
    }

    public function update(Request $request, TachePlanning $tache)
    {
        $this->abortSiPasLaMienne($request, $tache);

        if ($tache->estTerminee()) {
            return back()->withErrors(['tache' => 'Cette tâche est terminée : rouvrez-la avant de la modifier.']);
        }

        $data = $this->valider($request);
        $tache->update(['date' => $data['date'], 'titre' => $data['titre']]);

        return back()->with('status', 'Tâche modifiée.');
    }

    /** Bouton « Tâche terminée » (et « Rouvrir » tant que l'administratrice ne l'a pas vérifiée). */
    public function terminer(Request $request, TachePlanning $tache)
    {
        $this->abortSiPasLaMienne($request, $tache);

        if ($tache->estVerifiee()) {
            return back()->withErrors(['tache' => 'Cette tâche a déjà été vérifiée : elle ne peut plus être changée.']);
        }

        $tache->forceFill(['terminee_le' => $tache->estTerminee() ? null : now()])->save();

        return back()->with('status', $tache->estTerminee() ? 'Tâche marquée comme terminée.' : 'Tâche rouverte.');
    }

    public function destroy(Request $request, TachePlanning $tache)
    {
        $this->abortSiPasLaMienne($request, $tache);

        if ($tache->estTerminee()) {
            return back()->withErrors(['tache' => 'Une tâche terminée ne se supprime pas : rouvrez-la d’abord.']);
        }

        $tache->delete();

        return back()->with('status', 'Tâche supprimée.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'titre' => ['required', 'string', 'max:160'],
            'date' => ['required', 'date_format:Y-m-d'],
        ], [
            'titre.required' => 'Décrivez la tâche.',
            'titre.max' => 'La description est trop longue (160 caractères maximum).',
            'date.required' => 'Choisissez le jour.',
            'date.date_format' => 'Le jour n’est pas valide.',
        ]);
    }

    private function abortSiPasLaMienne(Request $request, TachePlanning $tache): void
    {
        abort_unless($tache->user_id === $request->user()->id, 404);
    }
}
