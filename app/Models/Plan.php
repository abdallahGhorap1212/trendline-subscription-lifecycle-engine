<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'trial_days',
        'active',
    ];

    protected $casts = [
        'trial_days' => 'integer',
        'active' => 'boolean',
    ];

    public function prices()
    {
        return $this->hasMany(PlanPrice::class);
    }

    public function scopeWithPrices(Builder $query): Builder
    {
        return $query->with('prices');
    }

    public static function booted()
    {
        static::creating(function (self $plan) {
            if (empty($plan->slug)) {
                $plan->slug = Str::slug($plan->name);
            }
        });

        static::updating(function (self $plan) {
            if (empty($plan->slug)) {
                $plan->slug = Str::slug($plan->name);
            }
        });
    }
}
