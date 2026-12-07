<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentService extends Model
{
    protected $fillable = ['appointment_id', 'name', 'duration_minutes', 'price'];

    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
}
