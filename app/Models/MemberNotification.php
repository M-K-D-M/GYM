<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberNotification extends Model
{
    protected $fillable = ['member_id', 'appointment_id', 'type', 'title', 'body', 'url', 'dedupe_key', 'read_at', 'push_sent_at'];
    protected function casts(): array { return ['read_at' => 'datetime', 'push_sent_at' => 'datetime']; }
    public function member(): BelongsTo { return $this->belongsTo(Member::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
}
