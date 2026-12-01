<?php

namespace App\Policies;

use App\Models\SecretSanta;
use App\Models\SecretSantaParticipant;
use App\Models\User;

class SecretSantaPolicy
{
    /**
     * The organizer, or anyone invited who has not declined.
     */
    public function view(User $user, SecretSanta $secretSanta): bool
    {
        return $secretSanta->organizer_id === $user->id
            || $secretSanta->participants()
                ->where('user_id', $user->id)
                ->where('status', '!=', SecretSantaParticipant::STATUS_DECLINED)
                ->exists();
    }

    /**
     * Invitations, exclusions, the draw itself: the organizer only, and only before the draw.
     */
    public function manage(User $user, SecretSanta $secretSanta): bool
    {
        return $secretSanta->organizer_id === $user->id && ! $secretSanta->isDrawn();
    }
}
