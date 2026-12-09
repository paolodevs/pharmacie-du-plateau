<?php

namespace App\Http\Controllers;

use App\Models\JournalAction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Comptes clients, vus par l'administratrice : volontairement réduits.
 * Elle voit le nom, la date d'inscription et l'état (e-mail masqué), et ne peut que SUSPENDRE ou RÉACTIVER.
 * Pas de création, de modification, de changement de mot de passe ni de suppression : le client gère son compte lui-même.
 */
class ClientsController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $statut = $request->query('statut');

        $clients = User::query()
            ->clients()
            ->nonSupprimes()
            ->when($q !== '', function ($query) use ($q) {
                $motif = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'like', $motif)->orWhere('email', 'like', $motif));
            })
            ->when($statut === 'actif', fn ($query) => $query->where('actif', true))
            ->when($statut === 'suspendu', fn ($query) => $query->where('actif', false))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('pages.admin.admin-clients', compact('clients', 'q', 'statut'));
    }

    public function suspendre(User $user)
    {
        $this->verifierClient($user);

        $user->actif = false;
        $user->save();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        // Le journal ne contient que l'identifiant du compte, aucune donnée personnelle du client.
        JournalAction::enregistrer('client.suspendu', $user);

        return back()->with('status', 'Compte client suspendu : la personne ne peut plus se connecter.');
    }

    public function reactiver(User $user)
    {
        $this->verifierClient($user);

        $user->actif = true;
        $user->save();

        JournalAction::enregistrer('client.reactive', $user);

        return back()->with('status', 'Compte client réactivé.');
    }

    private function verifierClient(User $user): void
    {
        abort_unless($user->role === 'client' && ! $user->estSupprime(), 404);
    }
}
