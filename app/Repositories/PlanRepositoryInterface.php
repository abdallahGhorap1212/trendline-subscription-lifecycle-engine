<?php

namespace App\Repositories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;

interface PlanRepositoryInterface extends BaseRepositoryInterface
{
    public function allWithPrices(array $columns = ['*']): Collection;

    public function findWithPrices(int|string $id, array $columns = ['*']): ?Plan;

    public function createWithPrices(array $data, array $prices): Plan;

    public function updateWithPrices(int|string $id, array $data, array $prices): ?Plan;
}
