<?php

namespace App\Repositories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentPlanRepository extends BaseRepository implements PlanRepositoryInterface
{
    public function __construct(Plan $plan)
    {
        parent::__construct($plan);
    }

    public function allWithPrices(array $columns = ['*']): Collection
    {
        return $this->newQuery()->with('prices')->get($columns);
    }

    public function findWithPrices(int|string $id, array $columns = ['*']): ?Plan
    {
        return $this->newQuery()->with('prices')->find($id, $columns);
    }

    public function createWithPrices(array $data, array $prices): Plan
    {
        return DB::transaction(function () use ($data, $prices) {
            $plan = $this->create($data);
            $plan->prices()->createMany($prices);

            return $plan->load('prices');
        });
    }

    public function updateWithPrices(int|string $id, array $data, array $prices): ?Plan
    {
        $plan = $this->find($id);

        if (! $plan) {
            return null;
        }

        return DB::transaction(function () use ($plan, $data, $prices) {
            $plan->update($data);
            $plan->prices()->delete();
            $plan->prices()->createMany($prices);

            return $plan->refresh()->load('prices');
        });
    }
}
