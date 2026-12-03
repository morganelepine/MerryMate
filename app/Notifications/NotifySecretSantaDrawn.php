<?php

namespace App\Notifications;

use App\Models\SecretSanta;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Only says the draw happened: who was drawn is shown on the SecretMate page, never stored or e-mailed.
 */
class NotifySecretSantaDrawn extends Notification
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
        return (new MailMessage)
            ->subject("Le tirage « {$this->secretSanta->name} » a eu lieu")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("Le tirage au sort « {$this->secretSanta->name} » vient d'avoir lieu. Découvre à qui tu vas offrir un cadeau… et garde le secret !")
            ->line('Pense aussi à choisir les listes que verra la personne qui t\'a tiré·e.')
            ->action('Découvrir qui j\'ai tiré', route('secret-santas.show', $this->secretSanta))
            ->salutation('À bientôt sur MerryMate !');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'secretSanta' => $this->secretSanta->name,
            'secretSantaId' => $this->secretSanta->id,
        ];
    }

    public function databaseType(object $notifiable): string
    {
        return 'secret-santa-drawn';
    }
}
