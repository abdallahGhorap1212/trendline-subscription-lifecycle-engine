<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPaymentAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_id',
        'amount_cents',
        'currency',
        'status',
        'message',
        'attempted_at',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'attempted_at' => 'datetime',
    ];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }
}
