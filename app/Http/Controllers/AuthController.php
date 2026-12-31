<?php

namespace App\Http\Controllers;

use App\Models\JournalAction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'accepte_conditions' => ['accepted'],
        ], [
            'name.required' => 'Indiquez votre nom.',
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
            'email.unique' => 'Un compte existe déjà avec cette adresse e-mail.',
            'password.required' => 'Choisissez un mot de passe.',
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'accepte_conditions.accepted' => 'Pour créer un compte, acceptez la politique de confidentialité et les conditions d’utilisation.',
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->role = 'client'; // fixé ici par le code, jamais par le formulaire
        $user->conditions_acceptees_le = now(); // preuve de l'acceptation
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
            'password.required' => 'Indiquez votre mot de passe.',
        ]);

        // 'actif' => true : un compte désactivé ne peut pas se connecter (même message, pour ne rien révéler).
        if (! Auth::attempt($credentials + ['actif' => true], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Adresse e-mail ou mot de passe incorrect, ou compte désactivé.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['derniere_connexion' => now()])->saveQuietly();

        if ($user->estPersonnel()) {
            JournalAction::enregistrer('connexion');
        }

        if ($user->role === 'client' && ! $user->hasVerifiedEmail()) {
            return redirect()->intended(route('verification.notice'));
        }

        // Retourne à la page demandée avant la connexion, sinon à l'accueil du rôle (admin, employé ou client).
        return redirect()->intended(route($user->accueil()));
    }

    public function logout(Request $request)
    {
        if ($request->user()?->estPersonnel()) {
            JournalAction::enregistrer('deconnexion');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
