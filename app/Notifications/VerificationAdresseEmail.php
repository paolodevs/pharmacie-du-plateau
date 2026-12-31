<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerificationAdresseEmail extends VerifyEmail
{
    protected function buildMailMessage($url)
    {
        $minutes = config('auth.verification.expire', 60);

        return (new MailMessage)
            ->subject('Vérification de votre adresse e-mail · Pharmacie du Plateau')
            ->greeting('Bonjour,')
            ->line('Pour terminer la création de votre compte client, confirmez votre adresse e-mail.')
            ->action('Vérifier mon adresse e-mail', $url)
            ->line("Ce lien est valable {$minutes} minutes et ne peut servir qu'une seule fois.")
            ->line('Si vous n’êtes pas à l’origine de cette inscription, ignorez ce message.')
            ->salutation('La Pharmacie du Plateau');
    }
}
