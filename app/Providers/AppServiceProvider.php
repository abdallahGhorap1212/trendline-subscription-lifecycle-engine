<?php

namespace App\Providers;

use App\Repositories\EloquentPlanRepository;
use App\Repositories\EloquentSubscriptionPaymentAttemptRepository;
use App\Repositories\EloquentSubscriptionRepository;
use App\Repositories\PlanRepositoryInterface;
use App\Repositories\SubscriptionPaymentAttemptRepositoryInterface;
use App\Repositories\SubscriptionRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PlanRepositoryInterface::class, EloquentPlanRepository::class);
        $this->app->bind(SubscriptionRepositoryInterface::class, EloquentSubscriptionRepository::class);
        $this->app->bind(
            SubscriptionPaymentAttemptRepositoryInterface::class,
            EloquentSubscriptionPaymentAttemptRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
