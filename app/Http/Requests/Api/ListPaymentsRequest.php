<?php

namespace App\Http\Requests\Api;

use App\Enums\Billing\PaymentStatus;
use App\Enums\Currency;
use Illuminate\Validation\Rule;

class ListPaymentsRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(PaymentStatus::class)],
            'currency' => ['sometimes', Rule::enum(Currency::class)],
            'customer' => ['sometimes', 'string', 'size:26'],
        ];
    }
}
