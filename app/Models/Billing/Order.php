<?php

namespace App\Models\Billing;

use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\TaxIdType;
use App\Enums\Billing\TaxTreatment;
use App\Enums\Currency;
use App\Models\Billing\Concerns\GuardsColumns;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Customer;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satın alma siparişi. Tek para birimi taşır; sepetten çıkıp yerleştirildiğinde (`pending`) tutar, vergi kararı
 * ve fatura bilgisi anlık görüntüsü kilitlenir. Durum ve tutar alanları istemci girdisiyle atanamaz
 * (hiçbiri doldurulabilir değildir; yalnız servisler yazar).
 *
 * @property OrderType $type
 * @property OrderStatus $status
 * @property OrderSource $source
 * @property Currency $currency
 * @property TaxTreatment|null $tax_treatment
 * @property TaxIdType|null $bill_tax_id_type
 * @property string $subtotal
 * @property string $discount_total
 * @property string $tax_total
 * @property string $total
 * @property string $tax_rate
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $placed_at
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $fulfilled_at
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $license_key_revealed_at
 */
class Order extends Model
{
    use GuardsColumns, HasPublicId, LogsModelActivity, PreventsDeletion, TracksAuthors;

    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar: erişim belirteci, IP ve tarayıcı bilgisi günlüğe girmez. */
    protected static array $activityLogAttributes = ['number', 'type', 'status', 'source', 'currency', 'subtotal', 'discount_total', 'tax_total', 'total', 'tax_treatment', 'tax_rate', 'coupon_id', 'subscription_id', 'placed_at', 'paid_at', 'fulfilled_at', 'cancelled_at', 'cancel_reason'];

    /** @var list<string> */
    protected $hidden = ['access_token_hash'];

    protected function casts(): array
    {
        return [
            'type' => OrderType::class,
            'status' => OrderStatus::class,
            'source' => OrderSource::class,
            'currency' => Currency::class,
            'tax_treatment' => TaxTreatment::class,
            'bill_tax_id_type' => TaxIdType::class,
            'subtotal' => 'decimal:4',
            'discount_total' => 'decimal:4',
            'tax_total' => 'decimal:4',
            'total' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'period_start' => 'immutable_datetime',
            'period_end' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'placed_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'fulfilled_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'license_key_revealed_at' => 'immutable_datetime',
        ];
    }

    /**
     * Sepet aşamasından çıkmış siparişte tutar, vergi, fatura bilgisi ve kimlik alanları kilitlidir.
     *
     * @return list<string>
     */
    protected function lockedColumns(): array
    {
        if ($this->getOriginal('status') === OrderStatus::Cart) {
            return [];
        }

        return [
            'number', 'customer_id', 'type', 'source', 'currency', 'subtotal', 'discount_total', 'tax_total', 'total',
            'coupon_id', 'tax_treatment', 'tax_rate', 'tax_note_key', 'bill_name', 'bill_tax_office', 'bill_tax_id_type',
            'bill_tax_id', 'bill_country', 'bill_city', 'bill_postal_code', 'bill_address', 'bill_email', 'locale', 'placed_at',
        ];
    }

    /** Sipariş tutarı para değer nesnesi olarak (float kullanılmaz). */
    public function money(): Money
    {
        return new Money($this->total, $this->currency->value);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        // `chaperone()`: kalemin `order` ilişkisi ek sorgu olmadan üst kayıttan doldurulur.
        return $this->hasMany(OrderItem::class)->orderBy('sort_order')->chaperone();
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return HasMany<CouponRedemption, $this> */
    public function couponRedemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }
}
