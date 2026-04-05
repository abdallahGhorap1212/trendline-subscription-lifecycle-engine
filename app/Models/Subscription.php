<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Subscription extends Model
{
    use HasFactory;

    public const STATUS_TRIALING = 'trialing';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAST_DUE = 'past_due';
    public const STATUS_CANCELED = 'canceled';
    public const STATUSES = [
        self::STATUS_TRIALING,
        self::STATUS_ACTIVE,
        self::STATUS_PAST_DUE,
        self::STATUS_CANCELED,
    ];

    protected $fillable = [
        'user_id',
        'plan_id',
        'plan_price_id',
        'status',
        'trial_ends_at',
        'current_period_ends_at',
        'grace_ends_at',
        'last_payment_attempt_at',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'current_period_ends_at' => 'datetime',
        'grace_ends_at' => 'datetime',
        'last_payment_attempt_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function planPrice()
    {
        return $this->belongsTo(PlanPrice::class);
    }

    public function paymentAttempts()
    {
        return $this->hasMany(SubscriptionPaymentAttempt::class);
    }

    public function scopeWithSummaryRelations(Builder $query): Builder
    {
        return $query->with(['user', 'plan', 'planPrice']);
    }

    public function scopeWithDetailRelations(Builder $query): Builder
    {
        return $query->with(['user', 'plan', 'planPrice', 'paymentAttempts']);
    }

    public function scopeForUser(Builder $query, ?int $userId): Builder
    {
        return $query->when($userId, fn (Builder $builder) => $builder->where('user_id', $userId));
    }

    public function scopeExpiredTrials(Builder $query, CarbonInterface $moment): Builder
    {
        return $query
            ->where('status', self::STATUS_TRIALING)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', $moment);
    }

    public function scopeExpiredGracePeriods(Builder $query, CarbonInterface $moment): Builder
    {
        return $query
            ->where('status', self::STATUS_PAST_DUE)
            ->whereNotNull('grace_ends_at')
            ->where('grace_ends_at', '<=', $moment);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function cancel(string $reason = null): bool
    {
        return $this->update([
            'status' => self::STATUS_CANCELED,
            'grace_ends_at' => null,
            'current_period_ends_at' => null,
        ]);
    }

    public function inGracePeriod(): bool
    {
        return $this->status === self::STATUS_PAST_DUE && $this->grace_ends_at && $this->grace_ends_at->isFuture();
    }
}
