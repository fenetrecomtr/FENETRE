<?php

namespace App\Models\Billing;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Currency;
use App\Models\Billing\Concerns\GuardsColumns;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Customer;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bir siparişe yönelik ödeme denemesi. `public_id` sağlayıcıya idempotency anahtarı olarak gider.
 * Kart verisi tutulmaz: yalnız marka, son dört hane ve sağlayıcı referansları saklanır.
 *
 * @property GatewayKey $gateway
 * @property PaymentKind $kind
 * @property PaymentStatus $status
 * @property Currency $currency
 * @property string $amount
 * @property CarbonImmutable|null $paid_at
 */
class Payment extends Model
{
    use GuardsColumns, HasPublicId, LogsModelActivity, PreventsDeletion, TracksAuthors;

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar: sağlayıcı oturum/ödeme referansları ve ham mesajlar girmez. */
    protected static array $activityLogAttributes = ['kind', 'attempt_no', 'gateway', 'amount', 'currency', 'status', 'failure_code', 'needs_review', 'review_reason', 'paid_at'];

    protected function casts(): array
    {
        return [
            'gateway' => GatewayKey::class,
            'kind' => PaymentKind::class,
            'status' => PaymentStatus::class,
            'currency' => Currency::class,
            'amount' => 'decimal:4',
            'fee_amount' => 'decimal:4',
            'fx_rate' => 'decimal:8',
            'reporting_amount' => 'decimal:4',
            'three_ds' => 'boolean',
            'needs_review' => 'boolean',
            'paid_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'last_synced_at' => 'immutable_datetime',
        ];
    }

    /** @return list<string> Tutar, para birimi ve bağlı sipariş/müşteri ödeme oluşturulduktan sonra değişmez. */
    protected function lockedColumns(): array
    {
        return ['order_id', 'customer_id', 'gateway', 'amount', 'currency'];
    }

    /** Ödeme tutarı para değer nesnesi olarak (float kullanılmaz). */
    public function money(): Money
    {
        return new Money($this->amount, $this->currency->value);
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

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return HasMany<PaymentDispute, $this> */
    public function disputes(): HasMany
    {
        return $this->hasMany(PaymentDispute::class);
    }
}
