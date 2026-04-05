<?php

namespace App\Repositories;

use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;

interface SubscriptionRepositoryInterface extends BaseRepositoryInterface
{
    public function listForUser(?int $userId = null): Collection;

    public function findWithDetails(int|string $id, array $columns = ['*']): ?Subscription;

    public function createSubscription(array $data): Subscription;
}
