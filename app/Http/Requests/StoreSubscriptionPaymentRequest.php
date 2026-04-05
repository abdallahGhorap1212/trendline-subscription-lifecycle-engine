<?php

namespace App\Http\Requests;

use App\Models\PlanPrice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['success', 'failure'])],
            'amount_cents' => ['required', 'integer', 'min:0'],
            'currency' => ['required', Rule::in(PlanPrice::CURRENCIES)],
            'message' => ['nullable', 'string'],
        ];
    }
}
