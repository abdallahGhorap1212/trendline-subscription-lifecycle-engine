<?php

namespace App\Http\Requests;

use App\Models\PlanPrice;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'plan_price_id' => ['required', 'integer', 'exists:plan_prices,id', function (string $attribute, mixed $value, Closure $fail): void {
                if (! $this->filled('plan_id')) {
                    return;
                }

                $belongsToPlan = PlanPrice::query()
                    ->whereKey($value)
                    ->where('plan_id', $this->integer('plan_id'))
                    ->exists();

                if (! $belongsToPlan) {
                    $fail('The selected plan price does not belong to the selected plan.');
                }
            }],
        ];
    }
}
