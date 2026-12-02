<?php

namespace App\Models;

use App\Support\SecretMateIcons;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SecretSantaParticipant extends Model
{
    public const STATUS_INVITED = 'invited';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';

    protected $fillable = [
        'secret_santa_id',
        'user_id',
        'status',
    ];

    // Who drew whom must never reach the organizer or other participants by accident.
    protected $hidden = [
        'receiver_id',
    ];

    protected static function booted(): void
    {
        // Kept when someone leaves and comes back: updateOrCreate only creates once.
        static::creating(function (SecretSantaParticipant $participant) {
            $participant->icon ??= SecretMateIcons::pick(
                self::where('secret_santa_id', $participant->secret_santa_id)->pluck('icon')->filter()->all(),
            );
        });
    }

    public function secretSanta(): BelongsTo
    {
        return $this->belongsTo(SecretSanta::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(self::class, 'receiver_id');
    }

    // The lists this participant shares with whoever draws them.
    public function lists(): BelongsToMany
    {
        return $this->belongsToMany(GiftList::class, 'secret_santa_participant_list');
    }

    public function scopeAccepted(Builder $query): void
    {
        $query->where('status', self::STATUS_ACCEPTED);
    }
}
