<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanRequest;
use App\Models\Plan;
use App\Services\PlanService;
use App\Traits\Api\Response\ResponseHandler;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    use ResponseHandler;

    public function __construct(
        private readonly PlanService $plans,
    ) {
    }

    public function index(): JsonResponse
    {
        return $this->responseData($this->plans->list());
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        return $this->responseData($this->plans->create($request->validated()), '', 201);
    }

    public function show(Plan $plan): JsonResponse
    {
        return $this->responseData($this->plans->show($plan));
    }

    public function update(StorePlanRequest $request, Plan $plan): JsonResponse
    {
        return $this->responseData($this->plans->update($plan, $request->validated()));
    }

    public function destroy(Plan $plan): JsonResponse
    {
        $this->plans->delete($plan);

        return $this->responseSuccess('Plan deleted.');
    }
}
