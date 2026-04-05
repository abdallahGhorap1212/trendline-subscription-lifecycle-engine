<?php

namespace App\Services;

use App\Models\Subscription;
use App\Repositories\SubscriptionPaymentAttemptRepositoryInterface;
use Illuminate\Support\Facades\DB;

class SubscriptionPaymentService
{
    public function __construct(
        private readonly SubscriptionPaymentAttemptRepositoryInterface $paymentAttempts,
        private readonly SubscriptionLifecycleService $lifecycle,
    ) {}

    public function record(Subscription $subscription, array $payload): array
    {
        return DB::transaction(function () use ($subscription, $payload) {
            $this->paymentAttempts->createForSubscription($subscription, [
                'amount_cents' => $payload['amount_cents'],
                'currency' => $payload['currency'],
                'status' => $payload['status'],
                'message' => $payload['message'] ?? null,
                'attempted_at' => now(),
            ]);

            if ($payload['status'] === 'success') {
                $planPrice = $subscription->planPrice()->firstOrFail();
                $this->lifecycle->recordPaymentSuccess($subscription, $planPrice);

                return [
                    'message' => 'Payment recorded. Subscription is active.',
                    'status_code' => 200,
                ];
            }

            $this->lifecycle->recordPaymentFailure($subscription);

            return [
                'message' => 'Payment failed. Subscription moved into past_due grace period.',
                'status_code' => 422,
            ];
        });
    }
}
