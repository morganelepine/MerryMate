<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The giver must not draw the receiver. One way only: the reverse is allowed unless excluded too.
 */
class SecretSantaExclusion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'secret_santa_id',
        'giver_id',
        'receiver_id',
    ];

    public function secretSanta(): BelongsTo
    {
        return $this->belongsTo(SecretSanta::class);
    }
}
