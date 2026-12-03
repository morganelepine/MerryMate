<?php

namespace App\Support;

use App\Models\FollowedList;
use App\Models\GiftList;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Who, besides its owner, can see a list and act on its ideas once signed in.
 * Private lists only exist for their owner: callers check that first.
 */
class ListAccess
{
    public static function isReader(int $userId, GiftList $list): bool
    {
        return FollowedList::where('user_id', $userId)->where('gift_list_id', $list->id)->exists()
            || self::isSecretSantaOf($userId, $list);
    }

    /**
     * The user drew the list owner in a Secret Santa where the owner shares this list.
     * This access is kept apart from following, so the owner never sees who drew them.
     */
    public static function isSecretSantaOf(int $userId, GiftList $list): bool
    {
        return self::drawn($userId, $list->user_id)
            ->join('secret_santa_participant_list as shared', 'shared.secret_santa_participant_id', '=', 'receiver.id')
            ->where('shared.gift_list_id', $list->id)
            ->exists();
    }

    /**
     * The user drew this person in a Secret Santa, whichever lists they share.
     */
    public static function drew(int $userId, int $ownerId): bool
    {
        return self::drawn($userId, $ownerId)->exists();
    }

    private static function drawn(int $userId, int $ownerId): Builder
    {
        return DB::table('secret_santa_participants as giver')
            ->join('secret_santa_participants as receiver', 'receiver.id', '=', 'giver.receiver_id')
            ->where('giver.user_id', $userId)
            ->where('receiver.user_id', $ownerId);
    }
}
