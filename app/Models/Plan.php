<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = ['gym_id', 'name', 'price', 'duration_days', 'description'];
    protected function casts(): array { return ['price' => 'decimal:2']; }
    public function gym(): BelongsTo { return $this->belongsTo(Gym::class); }
    public function members(): HasMany { return $this->hasMany(Member::class); }
}
