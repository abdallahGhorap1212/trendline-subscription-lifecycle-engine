<?php

namespace Database\Seeders;

use App\Models\PlanPrice;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Database\Seeder;

class SubscriptionSeeder extends Seeder
{
    public function run(SubscriptionService $subscriptions): void
    {
        $user = User::firstWhere('email', 'test@example.com');

        if (! $user) {
            $user = User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        $starterPlanPrice = PlanPrice::where('billing_cycle', PlanPrice::BILLING_MONTHLY)
            ->where('currency', 'AED')
            ->first();

        if (! $starterPlanPrice) {
            return;
        }

        $subscriptions->create([
            'user_id' => $user->id,
            'plan_id' => $starterPlanPrice->plan_id,
            'plan_price_id' => $starterPlanPrice->id,
        ]);
    }
}
