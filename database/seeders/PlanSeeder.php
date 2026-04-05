<?php

namespace Database\Seeders;

use App\Models\PlanPrice;
use App\Services\PlanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PlanSeeder extends Seeder
{
    public function run(PlanService $plans): void
    {
        $payloads = [
            [
                'name' => 'Starter',
                'slug' => Str::slug('Starter'),
                'description' => 'A simple starter plan for individuals and small teams.',
                'trial_days' => 7,
                'prices' => [
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'AED', 'amount_cents' => 5000],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'AED', 'amount_cents' => 54000],
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'USD', 'amount_cents' => 1400],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'USD', 'amount_cents' => 15000],
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'EGP', 'amount_cents' => 250000],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'EGP', 'amount_cents' => 2700000],
                ],
            ],
            [
                'name' => 'Growth',
                'slug' => Str::slug('Growth'),
                'description' => 'A scalable package for growing teams and projects.',
                'trial_days' => 14,
                'prices' => [
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'AED', 'amount_cents' => 12000],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'AED', 'amount_cents' => 129000],
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'USD', 'amount_cents' => 3300],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'USD', 'amount_cents' => 36000],
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'EGP', 'amount_cents' => 600000],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'EGP', 'amount_cents' => 6600000],
                ],
            ],
            [
                'name' => 'Enterprise',
                'slug' => Str::slug('Enterprise'),
                'description' => 'Advanced features and premium support for large organizations.',
                'trial_days' => 30,
                'prices' => [
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'AED', 'amount_cents' => 28000],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'AED', 'amount_cents' => 300000],
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'USD', 'amount_cents' => 7600],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'USD', 'amount_cents' => 82000],
                    ['billing_cycle' => PlanPrice::BILLING_MONTHLY, 'currency' => 'EGP', 'amount_cents' => 1400000],
                    ['billing_cycle' => PlanPrice::BILLING_YEARLY, 'currency' => 'EGP', 'amount_cents' => 15000000],
                ],
            ],
        ];

        foreach ($payloads as $planData) {
            $plans->create($planData);
        }
    }
}
