<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * « Mon profil » : le client gère lui-même son compte (modifier ses informations, supprimer son compte).
 * Le personnel ne passe pas par ici : ses comptes sont gérés par l'administratrice.
 */
class ProfilController extends Controller
{
    public function show(Request $request)
    {
        return view('pages.client.profil', [
            'user' => $request->user(),
            'conservationAnnees' => (int) config('pharmacie.conservation_annees', 5),
        ]);
    }

    public function update(Request $request)
    {
        $user = $this->clientConnecte($request);
        $emailChanged = strtolower((string) $request->input('email')) !== strtolower($user->email);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            // Le mot de passe n'est demandé que pour changer l'adresse e-mail (elle sert à se connecter).
            'current_password' => [Rule::requiredIf(fn () => $emailChanged), 'nullable', 'current_password'],
        ], [
            'name.required' => 'Indiquez votre nom.',
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
            'email.unique' => 'Un compte existe déjà avec cette adresse e-mail.',
            'current_password.required' => 'Pour changer votre adresse e-mail, indiquez votre mot de passe actuel.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
        ]);

        $user->fill($request->only('name', 'email'));

        if ($emailChanged) {
            $user->email_verified_at = null;
            $user->save();
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')->with('status', 'Votre nouvelle adresse doit être vérifiée. Un lien vient de vous être envoyé.');
        }

        $user->save();

        return back()->with('status', 'Vos informations ont été mises à jour.');
    }

    public function destroy(Request $request)
    {
        $user = $this->clientConnecte($request);

        $request->validate([
            'mot_de_passe_suppression' => ['required', 'current_password'],
        ], [
            'mot_de_passe_suppression.required' => 'Pour supprimer votre compte, indiquez votre mot de passe.',
            'mot_de_passe_suppression.current_password' => 'Le mot de passe est incorrect.',
        ]);

        $user->fermerLeCompte();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Votre compte a été supprimé.');
    }

    private function clientConnecte(Request $request): User
    {
        $user = $request->user();
        abort_if($user->estPersonnel(), 403);

        return $user;
    }
}
