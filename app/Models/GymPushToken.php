<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GymPushToken extends Model
{
    protected $fillable = ['gym_id', 'user_id', 'token', 'token_hash'];

    public function gym(): BelongsTo { return $this->belongsTo(Gym::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
