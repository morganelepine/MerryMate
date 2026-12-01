<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SecretSanta extends Model
{
    protected $fillable = [
        'organizer_id',
        'name',
        'budget',
        'exchange_date',
    ];

    protected $hidden = [
        'invite_code',
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'exchange_date' => 'date',
        'drawn_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (SecretSanta $secretSanta) {
            $secretSanta->invite_code ??= Str::random(32);
        });
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(SecretSantaParticipant::class);
    }

    public function exclusions(): HasMany
    {
        return $this->hasMany(SecretSantaExclusion::class);
    }

    public function isDrawn(): bool
    {
        return $this->drawn_at !== null;
    }
}
