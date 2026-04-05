<?php

namespace App\Repositories;

use App\Models\Subscription;
use App\Models\SubscriptionPaymentAttempt;

interface SubscriptionPaymentAttemptRepositoryInterface extends BaseRepositoryInterface
{
    public function createForSubscription(Subscription $subscription, array $data): SubscriptionPaymentAttempt;
}
