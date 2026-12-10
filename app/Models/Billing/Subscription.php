<?php

namespace App\Models\Billing;

use App\Enums\Billing\CancelReason;
use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Models\Billing\Concerns\GuardsColumns;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\SubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plan + modüller için tekrarlayan abonelik. Para birimi ve müşteri oluşturulduktan sonra değişmez;
 * `current_period_end` ödenmiş dönemin bitişidir.
 *
 * @property Currency $currency
 * @property BillingPeriod $billing_period
 * @property SubscriptionStatus $status
 * @property CollectionMethod $collection_method
 * @property GatewayKey $gateway
 * @property CancelReason|null $cancel_reason
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $trial_ends_at
 * @property CarbonImmutable $current_period_start
 * @property CarbonImmutable $current_period_end
 * @property CarbonImmutable|null $next_invoice_at
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $ended_at
 * @property bool $cancel_at_period_end
 */
class Subscription extends Model
{
    use GuardsColumns, HasPublicId, LogsModelActivity, PreventsDeletion, TracksAuthors;

    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['status', 'billing_period', 'collection_method', 'gateway', 'current_period_start', 'current_period_end', 'next_invoice_at', 'cancel_at_period_end', 'cancelled_at', 'cancel_reason', 'coupon_id', 'renewal_attempts'];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'billing_period' => BillingPeriod::class,
            'status' => SubscriptionStatus::class,
            'collection_method' => CollectionMethod::class,
            'gateway' => GatewayKey::class,
            'cancel_reason' => CancelReason::class,
            'started_at' => 'immutable_datetime',
            'trial_ends_at' => 'immutable_datetime',
            'current_period_start' => 'immutable_datetime',
            'current_period_end' => 'immutable_datetime',
            'next_invoice_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'past_due_since' => 'immutable_datetime',
            'cancel_at_period_end' => 'boolean',
        ];
    }

    /** @return list<string> Para birimi ve müşteri aboneliğe kilitlidir (değişiklik = yeni abonelik). */
    protected function lockedColumns(): array
    {
        return ['customer_id', 'currency'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<SubscriptionItem, $this> */
    public function items(): HasMany
    {
        // `chaperone()`: kalemin `subscription` ilişkisi ek sorgu olmadan üst kayıttan doldurulur.
        return $this->hasMany(SubscriptionItem::class)->chaperone();
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function defaultPaymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'default_payment_method_id');
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
