<?php

namespace App\Http\Requests;

use App\Models\PlanPrice;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'prices' => ['required', 'array', 'min:1', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_array($value)) {
                    return;
                }

                $duplicates = collect($value)
                    ->map(fn ($price) => is_array($price)
                        ? ($price['billing_cycle'] ?? '').':'.($price['currency'] ?? '')
                        : '')
                    ->duplicates();

                if ($duplicates->isNotEmpty()) {
                    $fail('Each billing cycle and currency combination must be unique per plan.');
                }
            }],
            'prices.*.billing_cycle' => ['required', Rule::in(PlanPrice::BILLING_CYCLES)],
            'prices.*.currency' => ['required', Rule::in(PlanPrice::CURRENCIES)],
            'prices.*.amount_cents' => ['required', 'integer', 'min:0'],
        ];
    }
}
