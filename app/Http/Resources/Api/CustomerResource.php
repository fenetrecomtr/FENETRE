<?php

namespace App\Http\Resources\Api;

use App\Models\Customer;
use Illuminate\Http\Request;

/**
 * Müşteri. İç not (`notes`) ve veritabanı kimliği dışarı çıkmaz.
 *
 * @property Customer $resource
 */
class CustomerResource extends ApiResource
{
    public static function schema(): array
    {
        return [
            'id' => ['type' => 'string', 'description' => 'Public identifier (ULID).'],
            'type' => ['type' => 'string', 'enum' => ['individual', 'organization']],
            'name' => ['type' => 'string'],
            'legal_name' => ['type' => ['string', 'null']],
            'tax_office' => ['type' => ['string', 'null']],
            'tax_number' => ['type' => ['string', 'null']],
            'email' => ['type' => ['string', 'null'], 'format' => 'email'],
            'phone' => ['type' => ['string', 'null']],
            'website' => ['type' => ['string', 'null']],
            'country_code' => ['type' => ['string', 'null']],
            'city' => ['type' => ['string', 'null']],
            'address' => ['type' => ['string', 'null']],
            'locale' => ['type' => ['string', 'null']],
            'status' => ['type' => 'string', 'enum' => ['active', 'passive']],
            'created_at' => ['type' => 'string', 'format' => 'date-time'],
            'updated_at' => ['type' => 'string', 'format' => 'date-time'],
        ];
    }

    protected function fields(Request $request): array
    {
        $customer = $this->resource;

        return [
            'id' => $customer->public_id,
            'type' => $customer->type->value,
            'name' => $customer->name,
            'legal_name' => $customer->legal_name,
            'tax_office' => $customer->tax_office,
            'tax_number' => $customer->tax_number,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'website' => $customer->website,
            'country_code' => $customer->country_code,
            'city' => $customer->city,
            'address' => $customer->address,
            'locale' => $customer->locale,
            'status' => $customer->status->value,
            'created_at' => $customer->created_at?->toIso8601String(),
            'updated_at' => $customer->updated_at?->toIso8601String(),
        ];
    }
}
