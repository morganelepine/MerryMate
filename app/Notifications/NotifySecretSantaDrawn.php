<?php

namespace App\Notifications;

use App\Models\SecretSanta;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Only says the draw happened: who was drawn is shown on the Secret Santa page, never stored here.
 */
class NotifySecretSantaDrawn extends Notification
{
    use Queueable;

    public function __construct(private SecretSanta $secretSanta)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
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
