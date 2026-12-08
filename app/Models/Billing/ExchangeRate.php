<?php

namespace App\Models\Billing;

use App\Enums\Billing\ExchangeRateSource;
use App\Models\Billing\Concerns\AppendOnly;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\ExchangeRateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Günlük kur satırı: 1 birim `base_currency` = `rate` birim `quote_currency`. Salt-eklemedir ve yalnız raporlama içindir.
 *
 * @property string $rate
 * @property CarbonImmutable $rate_date
 * @property ExchangeRateSource $source
 */
class ExchangeRate extends Model
{
    use AppendOnly;

    /** @use HasFactory<ExchangeRateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:8',
            'rate_date' => 'immutable_date',
            'source' => ExchangeRateSource::class,
        ];
    }
}
