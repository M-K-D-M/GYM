<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    protected $fillable = ['gym_id', 'member_id', 'checked_in_at'];
    protected function casts(): array { return ['checked_in_at' => 'datetime']; }
    public function gym(): BelongsTo { return $this->belongsTo(Gym::class); }
    public function member(): BelongsTo { return $this->belongsTo(Member::class); }
}
