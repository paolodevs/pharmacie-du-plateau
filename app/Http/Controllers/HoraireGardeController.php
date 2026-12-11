<?php

namespace App\Http\Controllers;

use App\Models\Garde;
use App\Models\Horaire;
use App\Models\JournalAction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HoraireGardeController extends Controller
{
    public function index()
    {
        return view('pages.admin.admin-planning', [
            'horaires' => Horaire::orderBy('jour')->get(),
            'gardes' => Garde::where('fin', '>=', today())->orderBy('debut')->get(),
        ]);
    }

    public function publique()
    {
        $aujourdhui = today();

        $gardes = Garde::where('fin', '>=', $aujourdhui)
            ->orderBy('debut')
            ->take(6)
            ->get();

        return view('pages.vitrine.horaires', [
            'horaires' => Horaire::orderBy('jour')->get(),
            'enCours' => $gardes->first(fn ($g) => Carbon::parse($g->debut)->lte($aujourdhui)),
            'prochaine' => $gardes->first(fn ($g) => Carbon::parse($g->debut)->gt($aujourdhui)),
            'gardes' => $gardes,
        ]);
    }

    /* ---------- Gardes ---------- */

    public function storeGarde(Request $request)
    {
        $data = $this->validerGarde($request);
        $garde = Garde::create($data);

        JournalAction::enregistrer('garde.creee', $garde, $this->resume($data));

        return back()->with('status', 'Garde enregistrée.');
    }

    public function updateGarde(Request $request, Garde $garde)
    {
        $data = $this->validerGarde($request, $garde);
        $garde->update($data);

        JournalAction::enregistrer('garde.modifiee', $garde, $this->resume($data));

        return back()->with('status', 'Garde modifiée.');
    }

    public function destroyGarde(Garde $garde)
    {
        JournalAction::enregistrer('garde.supprimee', $garde, $this->resume($garde->only(['debut', 'fin'])));

        $garde->delete();

        return back()->with('status', 'Garde supprimée.');
    }

    public function genererGardes(Request $request)
    {
        $data = $request->validate([
            'debut' => ['required', 'date'],
            'nombre' => ['required', 'integer', 'min:1', 'max:26'],
            // Fréquence modifiable à chaque génération (par défaut : une garde de 7 jours toutes les 3 semaines).
            'intervalle_semaines' => ['nullable', 'integer', 'min:1', 'max:12'],
            'duree_jours' => ['nullable', 'integer', 'min:1', 'max:14'],
        ], [
            'intervalle_semaines.integer' => 'L’intervalle doit être un nombre de semaines (entier).',
            'intervalle_semaines.min' => 'L’intervalle est d’au moins 1 semaine.',
            'intervalle_semaines.max' => 'L’intervalle est de 12 semaines au maximum.',
            'duree_jours.integer' => 'La durée doit être un nombre de jours (entier).',
            'duree_jours.min' => 'Une garde dure au moins 1 jour.',
            'duree_jours.max' => 'Une garde dure 14 jours au maximum.',
            'debut.required' => 'Indiquez le premier jour de garde.',
            'debut.date' => 'Le premier jour de garde n’est pas une date valide.',
            'nombre.required' => 'Indiquez le nombre de gardes.',
            'nombre.integer' => 'Le nombre de gardes doit être un nombre entier.',
            'nombre.min' => 'Créez au moins une garde.',
            'nombre.max' => 'Vous pouvez créer 26 gardes au maximum à la fois.',
        ]);

        $intervalle = (int) ($data['intervalle_semaines'] ?? 3);
        $duree = (int) ($data['duree_jours'] ?? 7);

        if ($duree > $intervalle * 7) {
            throw ValidationException::withMessages([
                'duree_jours' => 'La durée d’une garde ne peut pas dépasser l’intervalle entre deux gardes ('.($intervalle * 7).' jours).',
            ]);
        }

        $depart = Carbon::parse($data['debut']);
        $crees = 0;

        // Tout ou rien : si une écriture échoue, aucune garde de la série n'est enregistrée.
        DB::transaction(function () use ($data, $depart, $intervalle, $duree, &$crees) {
            for ($i = 0; $i < $data['nombre']; $i++) {
                $debut = $depart->copy()->addWeeks($intervalle * $i);
                $fin = $debut->copy()->addDays($duree - 1);

                // Une période qui en chevauche une déjà enregistrée est ignorée.
                if (! $this->chevauche($debut->toDateString(), $fin->toDateString())) {
                    Garde::create(['debut' => $debut->toDateString(), 'fin' => $fin->toDateString()]);
                    $crees++;
                }
            }

            JournalAction::enregistrer('gardes.generees', null, ['crees' => $crees, 'premier_jour' => $depart->toDateString(), 'intervalle_semaines' => $intervalle, 'duree_jours' => $duree]);
        });

        return back()->with('status', $crees.' garde(s) créée(s).');
    }

    /* ---------- Horaires habituels ---------- */

    public function updateHoraires(Request $request)
    {
        $request->validate([
            'horaires' => ['required', 'array'],
        ], [
            'horaires.required' => 'Les horaires sont manquants.',
        ]);

        $saisie = $request->input('horaires', []);
        $erreurs = [];
        $lignes = [];
        $noms = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];

        foreach ($noms as $jour => $nom) {
            $ligne = $saisie[$jour] ?? null;

            if (! is_array($ligne)) {
                $erreurs["horaires.$jour"] = "Les horaires du $nom sont manquants.";

                continue;
            }

            $ouvert = filter_var($ligne['ouvert'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if (! $ouvert) {
                $lignes[$jour] = ['ouvert' => false, 'ouverture' => null, 'fermeture' => null];

                continue;
            }

            $ouverture = $ligne['ouverture'] ?? '';
            $fermeture = $ligne['fermeture'] ?? '';
            $format = fn ($h) => is_string($h) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h) === 1;

            if (! $format($ouverture) || ! $format($fermeture)) {
                $erreurs["horaires.$jour"] = "Indiquez l’heure d’ouverture et de fermeture du $nom (format 08:00).";
            } elseif ($fermeture <= $ouverture) {
                $erreurs["horaires.$jour"] = "Le $nom : la fermeture doit être après l’ouverture.";
            } else {
                $lignes[$jour] = ['ouvert' => true, 'ouverture' => $ouverture, 'fermeture' => $fermeture];
            }
        }

        if ($erreurs) {
            throw ValidationException::withMessages($erreurs);
        }

        // Tout ou rien : les sept jours sont enregistrés ensemble, ou aucun.
        DB::transaction(function () use ($lignes) {
            foreach ($lignes as $jour => $valeurs) {
                Horaire::updateOrCreate(['jour' => $jour], $valeurs);
            }

            JournalAction::enregistrer('horaires.modifies');
        });

        return back()->with('status', 'Horaires enregistrés.');
    }

    /* ---------- Outils ---------- */

    private function validerGarde(Request $request, ?Garde $garde = null): array
    {
        $data = $request->validate([
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after_or_equal:debut'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'debut.required' => 'Indiquez la date de début.',
            'debut.date' => 'La date de début n’est pas valide.',
            'fin.required' => 'Indiquez la date de fin.',
            'fin.date' => 'La date de fin n’est pas valide.',
            'fin.after_or_equal' => 'La date de fin doit être le même jour que le début, ou après.',
            'note.max' => 'La note est trop longue (255 caractères au maximum).',
        ]);

        if ($this->chevauche(Carbon::parse($data['debut'])->toDateString(), Carbon::parse($data['fin'])->toDateString(), $garde)) {
            throw ValidationException::withMessages([
                'debut' => 'Cette période chevauche une garde déjà enregistrée.',
            ]);
        }

        return $data;
    }

    /** Vrai si une garde existe déjà sur tout ou partie de la période (en ignorant, si besoin, la garde modifiée). */
    private function chevauche(string $debut, string $fin, ?Garde $ignorer = null): bool
    {
        return Garde::whereDate('debut', '<=', $fin)
            ->whereDate('fin', '>=', $debut)
            ->when($ignorer, fn ($q) => $q->whereKeyNot($ignorer->getKey()))
            ->exists();
    }

    /** Dates seules dans le journal, sans la note libre. */
    private function resume(array $data): array
    {
        return [
            'debut' => Carbon::parse($data['debut'])->toDateString(),
            'fin' => Carbon::parse($data['fin'])->toDateString(),
        ];
    }
}
