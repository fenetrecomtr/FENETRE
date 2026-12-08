<?php

namespace App\Http\Requests\Api;

use App\Enums\CustomerStatus;
use App\Enums\CustomerType;
use Illuminate\Validation\Rule;

class ListCustomersRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(CustomerStatus::class)],
            'type' => ['sometimes', Rule::enum(CustomerType::class)],
        ];
    }
}
