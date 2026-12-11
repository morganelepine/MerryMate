<?php

namespace App\Policies;

use App\Models\SecretSanta;
use App\Models\User;

class SecretSantaPolicy
{
    /**
     * The organizer and the participants.
     */
    public function view(User $user, SecretSanta $secretSanta): bool
    {
        return $secretSanta->organizer_id === $user->id
            || $secretSanta->participants()->where('user_id', $user->id)->exists();
    }

    /**
     * Name, budget and date: the organizer, even after the draw (the date may move).
     */
    public function update(User $user, SecretSanta $secretSanta): bool
    {
        return $secretSanta->organizer_id === $user->id;
    }

    /**
     * Participants, exclusions, the draw itself: the organizer only, and only before the draw.
     */
    public function manage(User $user, SecretSanta $secretSanta): bool
    {
        return $secretSanta->organizer_id === $user->id && ! $secretSanta->isDrawn();
    }
}
