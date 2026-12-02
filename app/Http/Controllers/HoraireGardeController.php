<?php

namespace App\Http\Controllers;

use App\Models\Garde;
use App\Models\Horaire;
use Carbon\Carbon;
use Illuminate\Http\Request;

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

    public function storeGarde(Request $request)
    {
        Garde::create($this->validerGarde($request));

        return back()->with('status', 'Garde enregistrée.');
    }

    public function updateGarde(Request $request, Garde $garde)
    {
        $garde->update($this->validerGarde($request));

        return back()->with('status', 'Garde modifiée.');
    }

    public function destroyGarde(Garde $garde)
    {
        $garde->delete();

        return back()->with('status', 'Garde supprimée.');
    }

    public function genererGardes(Request $request)
    {
        $data = $request->validate([
            'debut' => ['required', 'date'],
            'nombre' => ['required', 'integer', 'min:1', 'max:26'],
        ], [
            'debut.required' => 'Indiquez le premier jour de garde.',
            'debut.date' => 'Le premier jour de garde n’est pas une date valide.',
            'nombre.required' => 'Indiquez le nombre de gardes.',
            'nombre.integer' => 'Le nombre de gardes doit être un nombre entier.',
            'nombre.min' => 'Créez au moins une garde.',
            'nombre.max' => 'Vous pouvez créer 26 gardes au maximum à la fois.',
        ]);

        $depart = Carbon::parse($data['debut']);
        $crees = 0;

        for ($i = 0; $i < $data['nombre']; $i++) {
            $debut = $depart->copy()->addWeeks(3 * $i);

            if (! Garde::whereDate('debut', $debut)->exists()) {
                Garde::create([
                    'debut' => $debut->toDateString(),
                    'fin' => $debut->copy()->addDays(6)->toDateString(),
                ]);
                $crees++;
            }
        }

        return back()->with('status', $crees.' garde(s) créée(s).');
    }

    private function validerGarde(Request $request): array
    {
        return $request->validate([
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
    }
}