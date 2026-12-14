<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = ['gym_id', 'type', 'name', 'phone', 'specialty', 'assignment'];

    public function gym(): BelongsTo { return $this->belongsTo(Gym::class); }
    public function assignedMembers(): HasMany { return $this->hasMany(Member::class, 'trainer_id'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
}
