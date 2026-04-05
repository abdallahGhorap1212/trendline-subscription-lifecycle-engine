<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubscriptionPaymentRequest;
use App\Models\Subscription;
use App\Services\SubscriptionPaymentService;
use App\Traits\Api\Response\ResponseHandler;
use Illuminate\Http\JsonResponse;

class SubscriptionPaymentController extends Controller
{
    use ResponseHandler;

    public function __construct(
        private readonly SubscriptionPaymentService $payments,
    ) {
    }

    public function store(StoreSubscriptionPaymentRequest $request, Subscription $subscription): JsonResponse
    {
        $result = $this->payments->record($subscription, $request->validated());

        return $this->responseCustomMessage($result['message'], $result['status_code']);
    }
}
