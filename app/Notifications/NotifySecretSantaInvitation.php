<?php

namespace App\Notifications;

use App\Models\SecretSantaInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to an e-mail address, which may not have an account yet.
 */
class NotifySecretSantaInvitation extends Notification
{
    use Queueable;

    public function __construct(private SecretSantaInvitation $invitation)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $secretSanta = $this->invitation->secretSanta;
        $organizer = $secretSanta->organizer->name;

        return (new MailMessage)
            ->subject("{$organizer} t'invite au tirage « {$secretSanta->name} »")
            ->greeting("Bonjour {$this->invitation->name},")
            ->line("{$organizer} organise un Secret Santa, « {$secretSanta->name} », sur MerryMate et t'invite à y participer.")
            ->action('Rejoindre le tirage', route('secret-santas.invitations.accept', $this->invitation->token))
            ->line('Pas encore de compte MerryMate ? Tu pourras en créer un en quelques secondes.')
            ->salutation('À bientôt sur MerryMate !');
    }
}
