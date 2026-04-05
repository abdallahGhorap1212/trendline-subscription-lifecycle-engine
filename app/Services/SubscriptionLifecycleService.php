<?php

namespace App\Services;

use App\Models\PlanPrice;
use App\Models\Subscription;
use Carbon\Carbon;

class SubscriptionLifecycleService
{
    public function handleTrialExpiration(): int
    {
        $subscriptions = Subscription::query()
            ->expiredTrials(Carbon::now())
            ->get();

        foreach ($subscriptions as $subscription) {
            $this->expireTrial($subscription);
        }

        return $subscriptions->count();
    }

    public function handleGracePeriodExpiration(): int
    {
        $subscriptions = Subscription::query()
            ->expiredGracePeriods(Carbon::now())
            ->get();

        foreach ($subscriptions as $subscription) {
            $subscription->cancel('Grace period expired.');
        }

        return $subscriptions->count();
    }

    public function recordPaymentSuccess(Subscription $subscription, PlanPrice $planPrice): Subscription
    {
        $subscription->update([
            'status' => Subscription::STATUS_ACTIVE,
            'plan_price_id' => $planPrice->id,
            'current_period_ends_at' => $this->nextBillingDate($planPrice),
            'grace_ends_at' => null,
            'last_payment_attempt_at' => Carbon::now(),
        ]);

        return $subscription->refresh();
    }

    public function recordPaymentFailure(Subscription $subscription): Subscription
    {
        if ($subscription->status === Subscription::STATUS_CANCELED) {
            return $subscription;
        }

        $subscription->update([
            'status' => Subscription::STATUS_PAST_DUE,
            'grace_ends_at' => Carbon::now()->addDays(3),
            'last_payment_attempt_at' => Carbon::now(),
        ]);

        return $subscription->refresh();
    }

    public function expireTrial(Subscription $subscription): Subscription
    {
        if ($subscription->status !== Subscription::STATUS_TRIALING) {
            return $subscription;
        }

        $subscription->update([
            'status' => Subscription::STATUS_PAST_DUE,
            'grace_ends_at' => Carbon::now()->addDays(3),
        ]);

        return $subscription->refresh();
    }

    public function nextBillingDate(PlanPrice $price): Carbon
    {
        $period = $price->billing_cycle === PlanPrice::BILLING_YEARLY ? '1 year' : '1 month';

        return Carbon::now()->add($period);
    }
}
