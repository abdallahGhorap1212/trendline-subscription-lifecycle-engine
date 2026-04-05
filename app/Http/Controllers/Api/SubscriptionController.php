<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubscriptionRequest;
use App\Http\Requests\UpdateSubscriptionStatusRequest;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use App\Traits\Api\Response\ResponseHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    use ResponseHandler;

    public function __construct(
        private readonly SubscriptionService $subscriptions,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $userId = $request->filled('user_id')
            ? (int) $request->query('user_id')
            : null;

        return $this->responseData($this->subscriptions->list($userId));
    }

    public function store(StoreSubscriptionRequest $request): JsonResponse
    {
        return $this->responseData($this->subscriptions->create($request->validated()), '', 201);
    }

    public function show(Subscription $subscription): JsonResponse
    {
        return $this->responseData($this->subscriptions->show($subscription));
    }

    public function update(UpdateSubscriptionStatusRequest $request, Subscription $subscription): JsonResponse
    {
        return $this->responseData(
            $this->subscriptions->updateStatus($subscription, $request->validated()['status'] ?? null)
        );
    }

    public function destroy(Subscription $subscription): JsonResponse
    {
        $this->subscriptions->cancel($subscription);

        return $this->responseSuccess('Subscription canceled.');
    }
}
