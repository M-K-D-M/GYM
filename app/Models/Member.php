<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $fillable = ['gym_id', 'plan_id', 'trainer_id', 'name', 'phone', 'expires_at', 'started_at', 'injuries', 'notes', 'portal_code_hash'];
    protected function casts(): array { return ['expires_at' => 'date', 'started_at' => 'date']; }
    public function gym(): BelongsTo { return $this->belongsTo(Gym::class); }
    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }
    public function trainer(): BelongsTo { return $this->belongsTo(Employee::class, 'trainer_id'); }
    public function routines(): HasMany { return $this->hasMany(Routine::class); }
    public function checkIns(): HasMany { return $this->hasMany(CheckIn::class); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function user() { return $this->hasOne(User::class); }
    public function portalNotifications(): HasMany { return $this->hasMany(MemberNotification::class); }
}
