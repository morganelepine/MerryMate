<?php

namespace App\Notifications;

use App\Models\SecretSanta;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotifySecretSantaInvitation extends Notification
{
    use Queueable;

    public function __construct(private SecretSanta $secretSanta)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $organizer = $this->secretSanta->organizer->name;

        return (new MailMessage)
            ->subject("{$organizer} t'invite au SecretMate « {$this->secretSanta->name} »")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("{$organizer} t'invite à participer au tirage au sort « {$this->secretSanta->name} » : chacun offre un cadeau à la personne qu'il a tirée, sans que personne ne sache qui l'a tiré.")
            ->action('Répondre à l\'invitation', route('secret-santas.show', $this->secretSanta))
            ->salutation('À bientôt sur MerryMate !');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'organizer' => $this->secretSanta->organizer->name,
            'secretSanta' => $this->secretSanta->name,
            'secretSantaId' => $this->secretSanta->id,
        ];
    }

    public function databaseType(object $notifiable): string
    {
        return 'secret-santa-invitation';
    }
}
