<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NouveauMessageMessagerie extends Notification
{
    public function __construct(private int $conversationId) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nouveau message dans la messagerie · Pharmacie du Plateau')
            ->greeting('Bonjour,')
            ->line('Un nouveau message attend l’équipe dans la messagerie privée.')
            ->action('Ouvrir la messagerie', route('messagerie-pro.show', $this->conversationId))
            ->line('Connectez-vous avec un compte autorisé pour consulter la conversation.')
            ->salutation('La Pharmacie du Plateau');
    }
}
