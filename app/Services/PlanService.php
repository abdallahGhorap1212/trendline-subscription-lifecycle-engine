<?php

namespace App\Services;

use App\Models\Plan;
use App\Repositories\PlanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class PlanService
{
    public function __construct(private readonly PlanRepositoryInterface $plans)
    {
    }

    public function list(): Collection
    {
        return $this->plans->allWithPrices();
    }

    public function show(Plan $plan): Plan
    {
        return $this->plans->findWithPrices($plan->id) ?? $plan->load('prices');
    }

    public function create(array $payload): Plan
    {
        return $this->plans->createWithPrices(
            $this->extractPlanAttributes($payload),
            $payload['prices']
        );
    }

    public function update(Plan $plan, array $payload): Plan
    {
        return $this->plans->updateWithPrices(
            $plan->id,
            $this->extractPlanAttributes($payload),
            $payload['prices']
        ) ?? $plan->refresh()->load('prices');
    }

    public function delete(Plan $plan): void
    {
        $this->plans->delete($plan->id);
    }

    private function extractPlanAttributes(array $payload): array
    {
        return array_diff_key($payload, ['prices' => null]);
    }
}
