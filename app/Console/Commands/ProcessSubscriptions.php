<?php

namespace App\Console\Commands;

use App\Services\SubscriptionLifecycleService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:process-subscriptions')]
#[Description('Process expired trials and expired grace periods for subscriptions.')]
class ProcessSubscriptions extends Command
{
    public function handle(SubscriptionLifecycleService $service): int
    {
        $expiredTrials = $service->handleTrialExpiration();
        $expiredGrace = $service->handleGracePeriodExpiration();

        $this->info("Expired trials: {$expiredTrials}");
        $this->info("Canceled past due subscriptions: {$expiredGrace}");

        return self::SUCCESS;
    }
}
