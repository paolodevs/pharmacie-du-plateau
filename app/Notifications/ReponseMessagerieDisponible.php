<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReponseMessagerieDisponible extends Notification
{
    public function __construct(private int $conversationId) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Une réponse est disponible · Pharmacie du Plateau')
            ->greeting('Bonjour,')
            ->line('La pharmacie a répondu dans votre messagerie privée.')
            ->action('Consulter ma messagerie', route('messagerie.show', $this->conversationId))
            ->line('Les réponses ne sont pas nécessairement immédiates.')
            ->salutation('La Pharmacie du Plateau');
    }
}
