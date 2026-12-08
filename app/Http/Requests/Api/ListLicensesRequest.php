<?php

namespace App\Http\Requests\Api;

use App\Enums\Licensing\LicenseStatus;
use Illuminate\Validation\Rule;

class ListLicensesRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(LicenseStatus::class)],
            'customer' => ['sometimes', 'string', 'size:26'],
        ];
    }
}
