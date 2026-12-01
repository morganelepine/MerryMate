<?php

namespace App\Notifications;

use App\Models\SecretSanta;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NotifySecretSantaInvitation extends Notification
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
