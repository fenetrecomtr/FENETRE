<?php

namespace App\Http\Resources\Api;

use App\Models\Support\SupportMessage;
use Illuminate\Http\Request;

/**
 * Talep iletisi (yalnız müşteriye görünen yanıtlar; iç not ve sistem olayları hiçbir koşulda dönmez).
 *
 * @property SupportMessage $resource
 */
class TicketMessageResource extends ApiResource
{
    public static function schema(): array
    {
        return [
            'id' => ['type' => 'string', 'description' => 'Public identifier (ULID).'],
            'direction' => ['type' => 'string', 'enum' => ['inbound', 'outbound']],
            'author_type' => ['type' => 'string'],
            'author_name' => ['type' => ['string', 'null']],
            'body' => ['type' => ['string', 'null'], 'description' => 'Plain text body; null when redacted.'],
            'created_at' => ['type' => 'string', 'format' => 'date-time'],
        ];
    }

    protected function fields(Request $request): array
    {
        $message = $this->resource;

        return [
            'id' => $message->public_id,
            'direction' => $message->direction->value,
            'author_type' => $message->author_type->value,
            'author_name' => $message->author_name,
            'body' => $message->redacted_at === null ? $message->body_text : null,
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }
}
