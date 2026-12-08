<?php

namespace App\Models\Billing;

use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\Billing\TaxRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Ülke bazlı vergi oranı. Sipariş ve fatura oranı KOPYALAR; sonradan oran değişimi geçmiş belgeyi etkilemez.
 * Kayıt silinmez, `valid_to` ile kapatılır.
 *
 * @property string $rate Yüzde (örn. 20.0000)
 * @property CarbonImmutable $valid_from
 * @property CarbonImmutable|null $valid_to
 */
#[Fillable(['code', 'country_code', 'name', 'rate', 'valid_from', 'valid_to', 'is_default'])]
class TaxRate extends Model
{
    use HasCleanTranslations, LogsModelActivity, TracksAuthors;

    /** @use HasFactory<TaxRateFactory> */
    use HasFactory;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['code', 'country_code', 'rate', 'valid_from', 'valid_to', 'is_default'];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'valid_from' => 'immutable_date',
            'valid_to' => 'immutable_date',
            'is_default' => 'boolean',
        ];
    }

    /**
     * Verilen günde yürürlükte olan oranlar.
     *
     * @param  Builder<TaxRate>  $query
     * @return Builder<TaxRate>
     */
    public function scopeEffectiveOn(Builder $query, CarbonInterface $date): Builder
    {
        $day = $date->toDateString();

        return $query->where('valid_from', '<=', $day)
            ->where(fn (Builder $range) => $range->whereNull('valid_to')->orWhere('valid_to', '>=', $day));
    }
}
