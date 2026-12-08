<?php

namespace App\Models\Billing;

use App\Enums\Billing\DisputeStatus;
use App\Enums\Billing\GatewayKey;
use App\Enums\Currency;
use App\Models\Billing\Concerns\GuardsColumns;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\PaymentDisputeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ödeme itirazı (chargeback). Sağlayıcı bildirmiyorsa yönetici elle açar.
 *
 * @property GatewayKey $gateway
 * @property DisputeStatus $status
 * @property Currency $currency
 * @property string $amount
 * @property CarbonImmutable $opened_at
 * @property CarbonImmutable|null $closed_at
 */
class PaymentDispute extends Model
{
    use GuardsColumns, HasPublicId, LogsModelActivity, PreventsDeletion, TracksAuthors;

    /** @use HasFactory<PaymentDisputeFactory> */
    use HasFactory;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['status', 'reason', 'amount', 'currency', 'evidence_due_at', 'opened_at', 'closed_at'];

    protected function casts(): array
    {
        return [
            'gateway' => GatewayKey::class,
            'status' => DisputeStatus::class,
            'currency' => Currency::class,
            'amount' => 'decimal:4',
            'fee_amount' => 'decimal:4',
            'evidence_due_at' => 'immutable_datetime',
            'opened_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
        ];
    }

    /** @return list<string> */
    protected function lockedColumns(): array
    {
        return ['payment_id', 'gateway', 'provider_dispute_ref', 'amount', 'currency'];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
