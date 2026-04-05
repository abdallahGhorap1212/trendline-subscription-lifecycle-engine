<?php

use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\SubscriptionPaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::apiResource('plans', PlanController::class)->except(['edit', 'create']);
    Route::apiResource('subscriptions', SubscriptionController::class)->except(['edit', 'create']);
    Route::post('subscriptions/{subscription}/payments', [SubscriptionPaymentController::class, 'store']);
});
