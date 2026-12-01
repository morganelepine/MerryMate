<?php

namespace App\Services;

use App\Models\SecretSanta;
use App\Models\SecretSantaParticipant;
use DomainException;
use Illuminate\Support\Facades\DB;

class SecretSantaDrawer
{
    public const MIN_PARTICIPANTS = 3;
    public const MAX_PARTICIPANTS = 50;

    /**
     * Draw among the accepted participants, once. Pending invitations are cancelled.
     *
     * @throws DomainException when already drawn, too few/many participants, or no assignment fits the exclusions.
     */
    public function draw(SecretSanta $secretSanta): void
    {
        DB::transaction(function () use ($secretSanta) {
            // Locked so that two clicks cannot draw twice.
            $secretSanta = SecretSanta::lockForUpdate()->findOrFail($secretSanta->id);

            if ($secretSanta->isDrawn()) {
                throw new DomainException('already_drawn');
            }

            $secretSanta->participants()->where('status', SecretSantaParticipant::STATUS_INVITED)->delete();
            $participantIds = $secretSanta->participants()->accepted()->pluck('id')->all();

            if (count($participantIds) < self::MIN_PARTICIPANTS || count($participantIds) > self::MAX_PARTICIPANTS) {
                throw new DomainException('participant_count');
            }

            $excluded = [];
            foreach ($secretSanta->exclusions()->get(['giver_id', 'receiver_id']) as $exclusion) {
                $excluded[$exclusion->giver_id][$exclusion->receiver_id] = true;
            }

            foreach ($this->assign($participantIds, $excluded) as $giverId => $receiverId) {
                SecretSantaParticipant::whereKey($giverId)->update(['receiver_id' => $receiverId]);
            }

            $secretSanta->forceFill(['drawn_at' => now()])->save();
        });
    }

    /**
     * Give each participant someone else to offer a gift to, everyone receiving exactly once.
     * This is a perfect bipartite matching (Kuhn's algorithm) over shuffled candidates:
     * polynomial, and it always finds an assignment when one exists, unlike naive retries.
     *
     * @param  int[]  $participantIds
     * @param  array<int, array<int, true>>  $excluded  giver id => [receiver id => true]
     * @return array<int, int> giver id => receiver id
     *
     * @throws DomainException when the exclusions leave no possible assignment.
     */
    public function assign(array $participantIds, array $excluded = []): array
    {
        $candidates = [];
        foreach ($participantIds as $giverId) {
            $candidates[$giverId] = array_values(array_filter(
                $participantIds,
                fn ($receiverId) => $receiverId !== $giverId && ! isset($excluded[$giverId][$receiverId]),
            ));
            shuffle($candidates[$giverId]);
        }

        $giverOf = [];
        $givers = $participantIds;
        shuffle($givers);

        foreach ($givers as $giverId) {
            $visited = [];
            if (! $this->findReceiver($giverId, $candidates, $giverOf, $visited)) {
                throw new DomainException('impossible');
            }
        }

        return array_flip($giverOf);
    }

    /**
     * Augmenting path: take a free receiver, or move their current giver to another one.
     */
    private function findReceiver(int $giverId, array $candidates, array &$giverOf, array &$visited): bool
    {
        foreach ($candidates[$giverId] as $receiverId) {
            if (isset($visited[$receiverId])) {
                continue;
            }
            $visited[$receiverId] = true;

            if (! isset($giverOf[$receiverId]) || $this->findReceiver($giverOf[$receiverId], $candidates, $giverOf, $visited)) {
                $giverOf[$receiverId] = $giverId;

                return true;
            }
        }

        return false;
    }
}
