<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SecretSantaInvitation extends Model
{
    protected $fillable = [
        'name',
        'email',
    ];

    // The token is the invitee's key: it only travels in their e-mail.
    protected $hidden = [
        'token',
    ];

    protected static function booted(): void
    {
        static::creating(function (SecretSantaInvitation $invitation) {
            $invitation->token ??= Str::random(64);
        });
    }

    public function secretSanta(): BelongsTo
    {
        return $this->belongsTo(SecretSanta::class);
    }
}
