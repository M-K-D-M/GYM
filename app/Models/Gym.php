<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gym extends Model
{
    protected $fillable = [
        'name', 'slug', 'address', 'phone', 'subscription_plan', 'billing_period', 'subscription_amount', 'subscription_status',
        'logo_path', 'brand_primary', 'brand_accent', 'brand_sidebar', 'brand_background', 'brand_background_secondary', 'background_mode',
        'services', 'opening_hours', 'points_per_visit', 'reward_points_threshold', 'reward_description',
    ];

    protected function casts(): array
    {
        return [
            'services' => 'array',
            'opening_hours' => 'array',
        ];
    }

    public function users(): HasMany { return $this->hasMany(User::class); }
    public function members(): HasMany { return $this->hasMany(Member::class); }
    public function plans(): HasMany { return $this->hasMany(Plan::class); }
    public function routines(): HasMany { return $this->hasMany(Routine::class); }
    public function checkIns(): HasMany { return $this->hasMany(CheckIn::class); }
    public function employees(): HasMany { return $this->hasMany(Employee::class); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function notifications(): HasMany { return $this->hasMany(GymNotification::class); }
    public function pushTokens(): HasMany { return $this->hasMany(GymPushToken::class); }
}
