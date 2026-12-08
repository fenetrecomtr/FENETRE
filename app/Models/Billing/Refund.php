<?php

namespace App\Models\Billing;

use App\Enums\Billing\RefundReason;
use App\Enums\Billing\RefundStatus;
use App\Enums\Currency;
use App\Models\Billing\Concerns\GuardsColumns;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\RefundFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ödeme iadesi. Toplam başarılı/bekleyen iade tutarı ödeme tutarını aşamaz (servis + kilit).
 *
 * @property RefundReason $reason
 * @property RefundStatus $status
 * @property Currency $currency
 * @property string $amount
 * @property CarbonImmutable|null $processed_at
 */
class Refund extends Model
{
    use GuardsColumns, HasPublicId, LogsModelActivity, PreventsDeletion, TracksAuthors;

    /** @use HasFactory<RefundFactory> */
    use HasFactory;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['amount', 'currency', 'reason', 'status', 'revoke_entitlements', 'processed_at'];

    protected function casts(): array
    {
        return [
            'reason' => RefundReason::class,
            'status' => RefundStatus::class,
            'currency' => Currency::class,
            'amount' => 'decimal:4',
            'revoke_entitlements' => 'boolean',
            'processed_at' => 'immutable_datetime',
        ];
    }

    /** @return list<string> İade tutarı ve bağlı ödeme/sipariş oluşturulduktan sonra değişmez. */
    protected function lockedColumns(): array
    {
        return ['payment_id', 'order_id', 'amount', 'currency'];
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

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'credit_note_id');
    }
}
