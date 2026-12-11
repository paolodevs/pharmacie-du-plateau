<?php

namespace App\Http\Controllers;

use App\Models\JournalAction;
use App\Models\Poste;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Gestion des comptes DU PERSONNEL (réservée aux administrateurs : voir routes/web.php).
 * Les clients gèrent leur propre compte (ProfilController) ; l'administratrice ne peut que les suspendre (ClientsController).
 * Règle de sécurité : on ne modifie jamais son PROPRE compte ici (on ne peut donc pas se retirer le rôle admin
 * ni se désactiver, et il reste toujours au moins un administrateur actif).
 */
class ComptesController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $statut = $request->query('statut');

        $comptes = User::query()
            ->personnel()
            ->with('poste')
            ->when($q !== '', function ($query) use ($q) {
                $motif = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'like', $motif)->orWhere('email', 'like', $motif));
            })
            ->when(in_array($role, ['admin', 'employe'], true), fn ($query) => $query->where('role', $role))
            ->when($statut === 'actif', fn ($query) => $query->where('actif', true))
            ->when($statut === 'desactive', fn ($query) => $query->where('actif', false))
            ->orderByRaw("case role when 'admin' then 0 else 1 end")
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('pages.admin.admin-comptes', [
            'comptes' => $comptes,
            'q' => $q,
            'role' => $role,
            'statut' => $statut,
            'postes' => Poste::orderBy('nom')->get(),
            'catalogue' => Permissions::CATALOGUE,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['employe', 'admin'])],
            'poste_id' => ['nullable', 'exists:postes,id'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::cles())],
            'password' => ['required', Password::min(12)],
        ], [
            'name.required' => 'Indiquez le nom de la personne.',
            'email.required' => 'Indiquez son adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
            'email.unique' => 'Un compte existe déjà avec cette adresse e-mail.',
            'role.required' => 'Choisissez un rôle.',
            'role.in' => 'Ce rôle n’est pas valide.',
            'password.required' => 'Choisissez un mot de passe provisoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 12 caractères.',
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->role = $data['role'];
        if ($user->role === 'employe') {
            // Le poste choisi donne les accès de départ (à ajuster ensuite avec « Accès »).
            $poste = ! empty($data['poste_id']) ? Poste::find($data['poste_id']) : null;
            $user->poste_id = $poste?->id;
            // Les cases cochées dans le formulaire l'emportent ; sans formulaire de cases, on prend les accès du poste.
            $user->permissions = $request->has('permissions_form')
                ? Permissions::nettoyer($data['permissions'] ?? [])
                : Permissions::nettoyer($poste?->permissions ?? Permissions::defautEmploye());
        }
        $user->actif = true;
        $user->doit_changer_mot_de_passe = true; // mot de passe provisoire
        $user->email_verified_at = now();
        $user->save();

        JournalAction::enregistrer('compte.cree', $user, ['role' => $user->role]);

        return back()->with('status', 'Compte créé pour '.$user->name.'. Transmettez-lui son mot de passe provisoire de vive voix : elle devra le changer à sa première connexion.');
    }

    public function updateRole(Request $request, User $user)
    {
        if ($refus = $this->refuserSurSoiMeme($user) ?? $this->refuserSiPasPersonnel($user)) {
            return $refus;
        }

        $data = $request->validate([
            'role' => ['required', Rule::in(['employe', 'admin'])],
        ], [
            'role.required' => 'Choisissez un rôle.',
            'role.in' => 'Ce rôle n’est pas valide.',
        ]);

        $ancien = $user->role;
        $user->role = $data['role'];
        $user->save();
        $this->fermerLesSessions($user); // la personne se reconnecte avec ses nouveaux droits

        JournalAction::enregistrer('compte.role_modifie', $user, ['ancien' => $ancien, 'nouveau' => $user->role]);

        return back()->with('status', 'Rôle de '.$user->name.' modifié.');
    }

    /** Poste (étiquette) et accès cochés pour un employé. Une administratrice a toujours tous les accès. */
    public function updateAcces(Request $request, User $user)
    {
        if ($refus = $this->refuserSurSoiMeme($user) ?? $this->refuserSiPasPersonnel($user)) {
            return $refus;
        }

        if (! $user->isEmploye()) {
            return back()->withErrors(['compte' => 'Une administratrice a déjà tous les accès : on ne les règle que pour un(e) employé(e).']);
        }

        $data = $request->validate([
            'poste_id' => ['nullable', 'exists:postes,id'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::cles())],
            'planning_postes' => ['nullable', 'array'],
            'planning_postes.*' => ['integer', 'exists:postes,id'],
        ]);

        $avant = $user->permissionsEffectives();
        $user->poste_id = $data['poste_id'] ?? null;
        $user->permissions = Permissions::nettoyer($data['permissions'] ?? []);
        $user->load('poste');
        // Les plannings consultables ne s'accordent qu'à un poste de direction ; sinon la liste est vidée.
        $user->planning_postes = $user->estDirection()
            ? array_values(array_unique(array_map('intval', $data['planning_postes'] ?? [])))
            : null;
        $user->save();

        JournalAction::enregistrer('compte.acces_modifies', $user, [
            'poste' => $user->poste?->nom,
            'retires' => array_values(array_diff($avant, $user->permissions)),
            'ajoutes' => array_values(array_diff($user->permissions, $avant)),
            'plannings_visibles' => $user->planning_postes ? Poste::whereIn('id', $user->planning_postes)->pluck('nom')->all() : [],
        ]);

        return back()->with('status', 'Accès de '.$user->name.' enregistrés (effectifs dès sa prochaine page).');
    }

    public function desactiver(User $user)
    {
        if ($refus = $this->refuserSurSoiMeme($user) ?? $this->refuserSiPasPersonnel($user)) {
            return $refus;
        }

        $user->actif = false;
        $user->save();
        $this->fermerLesSessions($user);

        JournalAction::enregistrer('compte.desactive', $user);

        return back()->with('status', 'Compte de '.$user->name.' désactivé : la personne ne peut plus se connecter.');
    }

    public function reactiver(User $user)
    {
        if ($refus = $this->refuserSurSoiMeme($user) ?? $this->refuserSiPasPersonnel($user)) {
            return $refus;
        }

        $user->actif = true;
        $user->save();

        JournalAction::enregistrer('compte.reactive', $user);

        return back()->with('status', 'Compte de '.$user->name.' réactivé.');
    }

    public function reinitialiserMotDePasse(Request $request, User $user)
    {
        if ($refus = $this->refuserSurSoiMeme($user) ?? $this->refuserSiPasPersonnel($user)) {
            return $refus;
        }

        // Une fois que la personne a choisi son propre mot de passe, l'administratrice n'y a plus accès :
        // la personne utilise « Mot de passe oublié » (lien envoyé par e-mail).
        if (! $user->doit_changer_mot_de_passe) {
            return back()->withErrors(['compte' => $user->name.' a déjà choisi son mot de passe : vous ne pouvez plus le modifier. Elle peut utiliser « Mot de passe oublié » sur la page de connexion.']);
        }

        $data = $request->validate([
            'password' => ['required', Password::min(12)],
        ], [
            'password.required' => 'Choisissez un nouveau mot de passe provisoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 12 caractères.',
        ]);

        $user->password = $data['password'];
        $user->remember_token = Str::random(60); // invalide aussi les connexions « se souvenir de moi »
        $user->doit_changer_mot_de_passe = true; // la personne choisira le sien à sa prochaine connexion
        $user->save();
        $this->fermerLesSessions($user);

        // Le mot de passe lui-même n'est JAMAIS écrit dans le journal.
        JournalAction::enregistrer('compte.mot_de_passe_reinitialise', $user);

        return back()->with('status', 'Mot de passe de '.$user->name.' réinitialisé. Transmettez-le lui de vive voix : elle devra le changer à sa prochaine connexion.');
    }

    /**
     * Suppression définitive d'un compte du personnel. Il faut l'avoir désactivé avant (garde-fou contre les fausses manœuvres).
     * Ses actions passées restent dans le journal, avec son nom seulement.
     */
    public function supprimer(User $user)
    {
        if ($refus = $this->refuserSurSoiMeme($user) ?? $this->refuserSiPasPersonnel($user)) {
            return $refus;
        }

        if ($user->actif) {
            return back()->withErrors(['compte' => 'Désactivez d’abord ce compte : on ne supprime qu’un compte déjà désactivé.']);
        }

        $nom = $user->name;
        $details = ['nom' => $user->name, 'role' => $user->role];

        DB::transaction(function () use ($user, $details) {
            // Le journal garde « qui » a fait quoi, même quand le compte disparaît.
            JournalAction::where('user_id', $user->id)->update(['auteur' => $user->name]);
            JournalAction::enregistrer('compte.supprime', $user, $details);
            $this->fermerLesSessions($user);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        return back()->with('status', 'Compte de '.$nom.' supprimé définitivement.');
    }

    /* ---------- Outils ---------- */

    /** Ici on ne gère que le personnel : un compte client se gère dans « Clients » (suspension seulement). */
    private function refuserSiPasPersonnel(User $user)
    {
        if (! $user->estPersonnel()) {
            return back()->withErrors(['compte' => 'Cet écran concerne uniquement le personnel de la pharmacie.']);
        }

        return null;
    }

    private function refuserSurSoiMeme(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['compte' => 'Vous ne pouvez pas modifier votre propre compte depuis cet écran.']);
        }

        return null;
    }

    /** Déconnecte immédiatement la personne partout (sessions enregistrées en base de données). */
    private function fermerLesSessions(User $user): void
    {
        // Annule aussi les cookies « se souvenir de moi » : sans cela, la personne pourrait se reconnecter toute seule.
        User::whereKey($user->id)->update(['remember_token' => Str::random(60)]);

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
