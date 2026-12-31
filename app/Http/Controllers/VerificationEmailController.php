<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationEmailController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('espace-client');
        }

        return view('pages.client.verifier-email');
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('espace-client');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Un nouveau lien de vérification vient de vous être envoyé. Pensez à regarder vos courriers indésirables.');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        abort_if($request->user()->hasVerifiedEmail(), 410);

        $request->fulfill();

        return redirect()->route('espace-client')->with('status', 'Votre adresse e-mail est vérifiée. Bienvenue dans votre espace client.');
    }
}
