<?php

namespace App\Http\Controllers;

use App\Models\JournalAction;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Trois parcours :
 *   1. « Mot de passe oublié »  : on demande un lien par e-mail          (demande / envoyerLien)
 *   2. « Nouveau mot de passe » : on ouvre le lien et on choisit         (formulaireReinitialisation / reinitialiser)
 *   3. « Changer mon mot de passe » : personne connectée                 (modifier / mettreAJour)
 */
class MotDePasseController extends Controller
{
    /* ---------- 1. Mot de passe oublié ---------- */

    public function demande()
    {
        return view('pages.client.mot-de-passe-oublie');
    }

    public function envoyerLien(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
        ]);

        // Un compte désactivé ne reçoit rien. Dans tous les cas, la réponse est la même :
        // on ne révèle jamais si une adresse e-mail possède un compte ou non.
        Broker::sendResetLink(['email' => $data['email'], 'actif' => true]);

        return back()->with('status', 'Si un compte correspond à cette adresse, un e-mail contenant un lien vient de lui être envoyé. Pensez à regarder vos courriers indésirables.');
    }

    /* ---------- 2. Nouveau mot de passe (lien reçu par e-mail) ---------- */

    public function formulaireReinitialisation(Request $request, string $token)
    {
        return view('pages.client.nouveau-mot-de-passe', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reinitialiser(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
        ]);

        // Le personnel doit choisir un mot de passe plus long que les clients.
        $cible = User::where('email', $request->input('email'))->first();
        $request->validate([
            'password' => ['required', 'confirmed', $cible ? $cible->reglesMotDePasse() : Password::min(8)],
        ], $this->messagesMotDePasse());

        $statut = Broker::reset(
            $request->only('email', 'password', 'password_confirmation', 'token') + ['actif' => true],
            function (User $user, string $motDePasse) use ($request) {
                $user->forceFill([
                    'password' => $motDePasse,
                    'remember_token' => Str::random(60),
                    'doit_changer_mot_de_passe' => false,
                ])->save();

                $this->fermerLesSessions($user);
                event(new PasswordReset($user));

                if ($user->estPersonnel()) {
                    // La personne n'est pas connectée ici : on indique son identifiant à la main.
                    JournalAction::create([
                        'user_id' => $user->id,
                        'action' => 'compte.mot_de_passe_oublie',
                        'cible_type' => 'User',
                        'cible_id' => $user->id,
                        'ip' => $request->ip(),
                    ]);
                }
            }
        );

        if ($statut === Broker::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Ce lien n’est plus valide ou a déjà servi. Faites une nouvelle demande.']);
    }

    /* ---------- 3. Changer mon mot de passe (personne connectée) ---------- */

    public function modifier(Request $request)
    {
        return view('pages.client.mot-de-passe', [
            'obligatoire' => (bool) $request->user()->doit_changer_mot_de_passe,
        ]);
    }

    public function mettreAJour(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', $user->reglesMotDePasse(), 'different:current_password'],
        ], [
            'current_password.required' => 'Indiquez votre mot de passe actuel.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.different' => 'Le nouveau mot de passe doit être différent de l’ancien.',
        ] + $this->messagesMotDePasse());

        $etaitProvisoire = $user->doit_changer_mot_de_passe;

        $user->forceFill([
            'password' => $request->input('password'),
            'remember_token' => Str::random(60),
            'doit_changer_mot_de_passe' => false,
        ])->save();

        // Les autres appareils sont déconnectés ; celui-ci reste connecté.
        $this->fermerLesSessions($user, garder: $request->session()->getId());

        if ($user->estPersonnel()) {
            JournalAction::enregistrer('compte.mot_de_passe_change');
        }

        if ($etaitProvisoire) {
            return redirect()->route($user->accueil())->with('status', 'Votre nouveau mot de passe est enregistré.');
        }

        return back()->with('status', 'Votre mot de passe a été modifié. Vos autres appareils ont été déconnectés.');
    }

    /* ---------- Outils ---------- */

    private function messagesMotDePasse(): array
    {
        return [
            'password.required' => 'Choisissez un nouveau mot de passe.',
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
            'password.min' => 'Le mot de passe est trop court (8 caractères minimum, 12 pour le personnel).',
        ];
    }

    private function fermerLesSessions(User $user, ?string $garder = null): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($garder, fn ($q) => $q->where('id', '!=', $garder))
                ->delete();
        }
    }
}
