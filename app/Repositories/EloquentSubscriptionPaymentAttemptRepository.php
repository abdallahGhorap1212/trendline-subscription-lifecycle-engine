<?php

namespace App\Repositories;

use App\Models\Subscription;
use App\Models\SubscriptionPaymentAttempt;

class EloquentSubscriptionPaymentAttemptRepository extends BaseRepository implements SubscriptionPaymentAttemptRepositoryInterface
{
    public function __construct(SubscriptionPaymentAttempt $model)
    {
        parent::__construct($model);
    }

    public function createForSubscription(Subscription $subscription, array $data): SubscriptionPaymentAttempt
    {
        return $subscription->paymentAttempts()->create($data);
    }
}
