<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Subscription;
use App\Repositories\PlanRepositoryInterface;
use App\Repositories\SubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class SubscriptionService
{
    public function __construct(
        private readonly SubscriptionRepositoryInterface $subscriptions,
        private readonly PlanRepositoryInterface $plans,
        private readonly SubscriptionLifecycleService $lifecycle,
    ) {
    }

    public function list(?int $userId = null): Collection
    {
        return $this->subscriptions->listForUser($userId);
    }

    public function show(Subscription $subscription): Subscription
    {
        return $this->subscriptions->findWithDetails($subscription->id) ?? $subscription->load(['user', 'plan', 'planPrice', 'paymentAttempts']);
    }

    public function create(array $payload): Subscription
    {
        $plan = $this->plans->findOrFail($payload['plan_id']);
        $planPrice = $plan->prices()->whereKey($payload['plan_price_id'])->firstOrFail();

        $subscription = $this->subscriptions->createSubscription([
            'user_id' => $payload['user_id'],
            'plan_id' => $plan->id,
            'plan_price_id' => $planPrice->id,
            'status' => $this->initialStatusFor($plan),
            'trial_ends_at' => $plan->trial_days > 0 ? now()->addDays($plan->trial_days) : null,
            'current_period_ends_at' => $plan->trial_days === 0 ? $this->lifecycle->nextBillingDate($planPrice) : null,
        ]);

        return $subscription->load(['plan', 'planPrice']);
    }

    public function updateStatus(Subscription $subscription, ?string $status): Subscription
    {
        if ($status === null) {
            return $subscription->refresh();
        }

        $subscription->update(['status' => $status]);

        return $subscription->refresh();
    }

    public function cancel(Subscription $subscription): Subscription
    {
        $subscription->cancel('Canceled by API request.');

        return $subscription->refresh();
    }

    private function initialStatusFor(Plan $plan): string
    {
        return $plan->trial_days > 0
            ? Subscription::STATUS_TRIALING
            : Subscription::STATUS_ACTIVE;
    }
}
