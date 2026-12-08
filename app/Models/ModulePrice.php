<?php

namespace App\Models;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Models\Concerns\LogsModelActivity;
use App\Support\Money;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Module için bir para biriminde ve dönemde tek fiyat satırı.
 *
 * @property Currency $currency
 * @property BillingPeriod $billing_period
 * @property string $amount
 */
#[Fillable(['currency', 'billing_period', 'amount'])]
class ModulePrice extends Model
{
    use BumpsSeoEpoch, LogsModelActivity;

    protected static string $activityLogName = 'catalog';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['currency', 'billing_period', 'amount'];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'billing_period' => BillingPeriod::class,
            'amount' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** Tutarı para değer nesnesi olarak verir (float kullanılmaz). */
    public function money(): Money
    {
        return new Money($this->amount, $this->currency->value);
    }
}
