<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlanPrice extends Model
{
    use HasFactory;

    public const BILLING_MONTHLY = 'monthly';
    public const BILLING_YEARLY = 'yearly';

    public const BILLING_CYCLES = [
        self::BILLING_MONTHLY,
        self::BILLING_YEARLY,
    ];

    public const CURRENCIES = [
        'AED',
        'USD',
        'EGP',
    ];

    protected $fillable = [
        'plan_id',
        'billing_cycle',
        'currency',
        'amount_cents',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
