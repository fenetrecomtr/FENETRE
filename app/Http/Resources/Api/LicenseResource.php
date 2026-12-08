<?php

namespace App\Http\Resources\Api;

use App\Models\License;
use Illuminate\Http\Request;

/**
 * Lisans özeti. Lisans anahtarı ve özeti (`key`, `key_hash`) HİÇBİR koşulda dışarı çıkmaz; yalnız ipucu (`key_hint`) döner.
 * İç not da dahil değildir.
 *
 * @property License $resource
 */
class LicenseResource extends ApiResource
{
    public static function schema(): array
    {
        return [
            'id' => ['type' => 'string', 'description' => 'Public identifier (ULID).'],
            'customer_id' => ['type' => ['string', 'null'], 'description' => 'Public identifier of the customer.'],
            'plan_code' => ['type' => ['string', 'null']],
            'status' => ['type' => 'string', 'enum' => ['active', 'suspended', 'revoked']],
            'key_hint' => ['type' => ['string', 'null'], 'description' => 'Last characters of the license key; the key itself is never exposed.'],
            'source' => ['type' => 'string'],
            'issued_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            'expires_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            'grace_days' => ['type' => 'integer'],
            'max_activations' => ['type' => 'integer'],
            'update_channel' => ['type' => ['string', 'null']],
            'reported_version' => ['type' => ['string', 'null']],
            'last_check_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            'created_at' => ['type' => 'string', 'format' => 'date-time'],
            'updated_at' => ['type' => 'string', 'format' => 'date-time'],
        ];
    }

    protected function fields(Request $request): array
    {
        $license = $this->resource;

        return [
            'id' => $license->public_id,
            'customer_id' => $license->customer?->public_id,
            'plan_code' => $license->plan?->code,
            'status' => $license->status->value,
            'key_hint' => $license->key_hint,
            'source' => $license->source->value,
            'issued_at' => $license->issued_at->toIso8601String(),
            'expires_at' => $license->expires_at?->toIso8601String(),
            'grace_days' => $license->grace_days,
            'max_activations' => $license->max_activations,
            'update_channel' => $license->update_channel,
            'reported_version' => $license->reported_version,
            'last_check_at' => $license->last_check_at?->toIso8601String(),
            'created_at' => $license->created_at?->toIso8601String(),
            'updated_at' => $license->updated_at?->toIso8601String(),
        ];
    }
}
