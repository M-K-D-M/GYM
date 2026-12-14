<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    protected $fillable = ['gym_id', 'member_id', 'employee_id', 'starts_at', 'ends_at', 'total_cost', 'status', 'payment_status'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'total_cost' => 'decimal:2'];
    }

    public function gym(): BelongsTo { return $this->belongsTo(Gym::class); }
    public function member(): BelongsTo { return $this->belongsTo(Member::class); }
    public function services(): HasMany { return $this->hasMany(AppointmentService::class); }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
}
