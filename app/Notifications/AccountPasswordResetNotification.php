<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Construit le courriel de réinitialisation avec le lien propre au portail universitaire. */
class AccountPasswordResetNotification extends Notification
{
    /**
     * Initialise les propriétés à partir des dépendances ou valeurs fournies au constructeur.
     */
    public function __construct(private readonly string $token)
    {
    }

    /**
     * Choisit les canaux par lesquels cette notification est remise au destinataire.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Construit le message électronique envoyé au destinataire de la notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
        $expiration = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Définition ou réinitialisation de votre mot de passe')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Une demande de définition ou de réinitialisation du mot de passe de votre compte universitaire a été effectuée.')
            ->action('Choisir mon mot de passe', $url)
            ->line("Ce lien expire dans {$expiration} minutes.")
            ->line('Si vous n’êtes pas à l’origine de cette demande, ignorez ce message.');
    }
}
