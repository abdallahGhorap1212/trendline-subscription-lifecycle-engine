<?php

namespace App\Repositories;

use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;

class EloquentSubscriptionRepository extends BaseRepository implements SubscriptionRepositoryInterface
{
    public function __construct(Subscription $subscription)
    {
        parent::__construct($subscription);
    }

    public function listForUser(?int $userId = null): Collection
    {
        return $this->newQuery()
            ->withSummaryRelations()
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->get();
    }

    public function findWithDetails(int|string $id, array $columns = ['*']): ?Subscription
    {
        return $this->newQuery()->withDetailRelations()->find($id, $columns);
    }

    public function createSubscription(array $data): Subscription
    {
        return $this->create($data);
    }
}
