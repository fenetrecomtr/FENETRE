<?php

namespace App\Http\Resources\Support;

use App\Enums\Support\MessageDirection;
use App\Models\Support\SupportMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * ERP'ye dönen konuşma iletisi. Yazar adı/e-postası açıklanmaz (ajan kimliği sızmaz); yalnız tarafı belirtilir:
 * `you` = müşteri, `support` = destek ekibi. İç notlar bu kaynağa hiç verilmez.
 *
 * @mixin SupportMessage
 */
class ErpMessageResource extends JsonResource
{
    public static $wrap = 'message';

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'from' => $this->direction === MessageDirection::Inbound ? 'you' : 'support',
            'body' => $this->body_text,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
