<?php

namespace App\Models\Billing;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentEventStatus;
use App\Models\Billing\Concerns\GuardsColumns;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\PaymentEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Doğrulanmış sağlayıcı olayı (webhook). Salt-eklemedir; yalnız işleme durumu sütunları (ve saklama süresi dolunca
 * `payload`) güncellenir. Geçersiz imzalı istekler bu tabloya yazılmaz.
 *
 * @property GatewayKey $gateway
 * @property PaymentEventStatus $status
 * @property array<string, mixed>|null $payload
 * @property CarbonImmutable $received_at
 * @property CarbonImmutable|null $processed_at
 */
class PaymentEvent extends Model
{
    use GuardsColumns, HasPublicId, PreventsDeletion;

    /** @use HasFactory<PaymentEventFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'gateway' => GatewayKey::class,
            'status' => PaymentEventStatus::class,
            'payload' => 'array',
            'provider_created_at' => 'immutable_datetime',
            'received_at' => 'immutable_datetime',
            'processed_at' => 'immutable_datetime',
        ];
    }

    /** @return list<string> Olayın kimliği ve içeriği özeti değişmez. */
    protected function lockedColumns(): array
    {
        return ['gateway', 'provider_event_id', 'event_type', 'payload_hash', 'provider_created_at', 'received_at', 'ip'];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
