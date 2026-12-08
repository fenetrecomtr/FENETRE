<?php

namespace App\Models\Billing;

use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\BillingProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Müşteri başına tek faturalama kimliği: unvan, vergi bilgisi ve fatura adresi.
 * Vergi numarası doğrulama sonucu (`tax_id_status`) yalnızca servisler tarafından yazılır.
 *
 * @property TaxIdType $tax_id_type
 * @property TaxIdStatus $tax_id_status
 * @property CarbonImmutable|null $tax_id_checked_at
 * @property CarbonImmutable|null $trial_consumed_at
 */
#[Fillable(['billing_name', 'tax_office', 'tax_id_type', 'tax_id', 'country_code', 'city', 'postal_code', 'address', 'invoice_email', 'preferred_currency', 'locale'])]
class BillingProfile extends Model
{
    /** @use HasFactory<BillingProfileFactory> */
    use HasFactory;

    use LogsModelActivity, TracksAuthors;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['billing_name', 'tax_office', 'tax_id_type', 'tax_id', 'tax_id_status', 'country_code', 'city', 'postal_code', 'invoice_email', 'preferred_currency', 'locale'];

    protected function casts(): array
    {
        return [
            'tax_id_type' => TaxIdType::class,
            'tax_id_status' => TaxIdStatus::class,
            'tax_id_checked_at' => 'immutable_datetime',
            'trial_consumed_at' => 'immutable_datetime',
        ];
    }

    /** Vergi numarası boşluksuz ve büyük harfle saklanır (aramada ve deneme tekrar denetiminde tutarlılık için). */
    protected function setTaxIdAttribute(?string $value): void
    {
        $this->attributes['tax_id'] = $value === null ? null : strtoupper(preg_replace('/[\s.\-]+/', '', $value) ?? $value);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<PaymentMethod, $this> */
    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class, 'customer_id', 'customer_id');
    }
}
