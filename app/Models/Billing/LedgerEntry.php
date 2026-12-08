<?php

namespace App\Models\Billing;

use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\LedgerDirection;
use App\Enums\Billing\LedgerEntryType;
use App\Enums\Currency;
use App\Models\Billing\Concerns\AppendOnly;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\LedgerEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cari defter satırı: SALT-EKLEME. Güncellenemez ve silinemez; düzeltme ters kayıtla yapılır.
 * Bakiye sütunu yoktur; bakiye `LedgerService::balance()` ile SUM'dan türetilir.
 *
 * @property Currency $currency
 * @property LedgerAccount $account
 * @property LedgerDirection $direction
 * @property LedgerEntryType $entry_type
 * @property string $amount
 * @property-read string|null $total Gruplanmış sorgudaki SUM(amount) takma adı
 * @property CarbonImmutable $occurred_at
 */
class LedgerEntry extends Model
{
    use AppendOnly;

    /** @use HasFactory<LedgerEntryFactory> */
    use HasFactory;

    /** Defterde yalnız oluşturma zamanı tutulur. */
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'account' => LedgerAccount::class,
            'direction' => LedgerDirection::class,
            'entry_type' => LedgerEntryType::class,
            'amount' => 'decimal:4',
            'occurred_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
