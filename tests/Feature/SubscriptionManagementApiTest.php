<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class SubscriptionManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_can_be_created_with_prices_through_api(): void
    {
        $response = $this->postJson('/api/v1/plans', [
            'name' => 'Scale',
            'description' => 'Plan for scaling teams.',
            'trial_days' => 10,
            'prices' => [
                [
                    'billing_cycle' => PlanPrice::BILLING_MONTHLY,
                    'currency' => 'USD',
                    'amount_cents' => 2900,
                ],
                [
                    'billing_cycle' => PlanPrice::BILLING_YEARLY,
                    'currency' => 'USD',
                    'amount_cents' => 29000,
                ],
            ],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('name', 'Scale')
            ->assertJsonPath('trial_days', 10)
            ->assertJsonCount(2, 'prices');

        $this->assertDatabaseHas('plans', [
            'name' => 'Scale',
            'trial_days' => 10,
        ]);

        $this->assertDatabaseHas('plan_prices', [
            'billing_cycle' => PlanPrice::BILLING_MONTHLY,
            'currency' => 'USD',
            'amount_cents' => 2900,
        ]);
    }

    public function test_subscription_creation_starts_in_trial_when_plan_has_trial_days(): void
    {
        $user = User::factory()->create();
        $plan = $this->createPlan('Starter Trial', 7);
        $planPrice = $this->createPrice($plan, PlanPrice::BILLING_MONTHLY, 'USD', 1500);

        $response = $this->postJson('/api/v1/subscriptions', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'plan_price_id' => $planPrice->id,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('status', Subscription::STATUS_TRIALING)
            ->assertJsonPath('plan.id', $plan->id)
            ->assertJsonPath('plan_price.id', $planPrice->id);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'plan_price_id' => $planPrice->id,
            'status' => Subscription::STATUS_TRIALING,
        ]);
    }

    public function test_subscription_creation_validates_plan_price_belongs_to_plan(): void
    {
        $user = User::factory()->create();
        $starterPlan = $this->createPlan('Starter', 7);
        $growthPlan = $this->createPlan('Growth', 0);
        $growthPrice = $this->createPrice($growthPlan, PlanPrice::BILLING_MONTHLY, 'USD', 2500);

        $response = $this->postJson('/api/v1/subscriptions', [
            'user_id' => $user->id,
            'plan_id' => $starterPlan->id,
            'plan_price_id' => $growthPrice->id,
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['plan_price_id']);
    }

    public function test_failed_payment_records_attempt_and_moves_subscription_to_past_due(): void
    {
        $user = User::factory()->create();
        $plan = $this->createPlan('Growth', 0);
        $planPrice = $this->createPrice($plan, PlanPrice::BILLING_MONTHLY, 'USD', 2500);

        $subscription = Subscription::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'plan_price_id' => $planPrice->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_ends_at' => now()->addMonth(),
        ]);

        $response = $this->postJson("/api/v1/subscriptions/{$subscription->id}/payments", [
            'status' => 'failure',
            'amount_cents' => 2500,
            'currency' => 'USD',
            'message' => 'Card declined',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonPath('message', 'Payment failed. Subscription moved into past_due grace period.');

        $subscription->refresh();

        $this->assertSame(Subscription::STATUS_PAST_DUE, $subscription->status);
        $this->assertNotNull($subscription->grace_ends_at);
        $this->assertNotNull($subscription->last_payment_attempt_at);

        $this->assertDatabaseHas('subscription_payment_attempts', [
            'subscription_id' => $subscription->id,
            'status' => 'failure',
            'currency' => 'USD',
            'amount_cents' => 2500,
            'message' => 'Card declined',
        ]);
    }

    public function test_process_subscriptions_command_expires_trials_and_cancels_expired_grace_periods(): void
    {
        Carbon::setTestNow('2026-04-05 10:00:00');

        try {
            $user = User::factory()->create();

            $trialPlan = $this->createPlan('Trial Plan', 7);
            $trialPrice = $this->createPrice($trialPlan, PlanPrice::BILLING_MONTHLY, 'USD', 1200);

            $pastDuePlan = $this->createPlan('Past Due Plan', 0);
            $pastDuePrice = $this->createPrice($pastDuePlan, PlanPrice::BILLING_MONTHLY, 'USD', 2200);

            $expiredTrial = Subscription::query()->create([
                'user_id' => $user->id,
                'plan_id' => $trialPlan->id,
                'plan_price_id' => $trialPrice->id,
                'status' => Subscription::STATUS_TRIALING,
                'trial_ends_at' => now()->subDay(),
            ]);

            $expiredGrace = Subscription::query()->create([
                'user_id' => $user->id,
                'plan_id' => $pastDuePlan->id,
                'plan_price_id' => $pastDuePrice->id,
                'status' => Subscription::STATUS_PAST_DUE,
                'grace_ends_at' => now()->subHour(),
            ]);

            $this->artisan('app:process-subscriptions')
                ->assertSuccessful();

            $expiredTrial->refresh();
            $expiredGrace->refresh();

            $this->assertSame(Subscription::STATUS_PAST_DUE, $expiredTrial->status);
            $this->assertTrue($expiredTrial->grace_ends_at->isFuture());

            $this->assertSame(Subscription::STATUS_CANCELED, $expiredGrace->status);
            $this->assertNull($expiredGrace->grace_ends_at);
        } finally {
            Carbon::setTestNow();
        }
    }

    private function createPlan(string $name, int $trialDays): Plan
    {
        return Plan::query()->create([
            'name' => $name,
            'slug' => Str::slug($name.'-'.Str::lower((string) Str::uuid())),
            'description' => $name.' description',
            'trial_days' => $trialDays,
        ]);
    }

    private function createPrice(Plan $plan, string $billingCycle, string $currency, int $amountCents): PlanPrice
    {
        return $plan->prices()->create([
            'billing_cycle' => $billingCycle,
            'currency' => $currency,
            'amount_cents' => $amountCents,
        ]);
    }
}
