<?php

namespace App\Filament\Resources\Customers\Filters;

use App\Enums\CustomerStatus;
use App\Enums\CustomerType;
use App\Models\Customer;
use App\Support\Countries;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Müşteri listesinin gelişmiş filtre seti.
 *
 * Filtreler birbirine AND ile bağlanır; her filtre kendi gösterge rozetini üretir.
 */
class CustomerFilters
{
    /** Aranabilir seçeneklerde tek seferde döndürülen en çok kayıt. */
    private const OPTION_LIMIT = 50;

    /** @return array<int, BaseFilter> */
    public static function make(): array
    {
        return [
            SelectFilter::make('type')
                ->label(__('customers.fields.type'))
                ->options(CustomerType::class)
                ->multiple(),
            SelectFilter::make('status')
                ->label(__('customers.fields.status'))
                ->options(CustomerStatus::class)
                ->multiple(),
            SelectFilter::make('country_code')
                ->label(__('customers.fields.country'))
                ->multiple()
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => self::searchCountries($search))
                ->getOptionLabelsUsing(fn (array $values): array => self::countryLabels($values)),
            SelectFilter::make('city')
                ->label(__('customers.fields.city'))
                ->multiple()
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => self::searchCities($search))
                ->getOptionLabelsUsing(fn (array $values): array => array_combine($values, $values)),
            SelectFilter::make('locale')
                ->label(__('customers.fields.locale'))
                ->options(config('locales.supported'))
                ->multiple(),
            TernaryFilter::make('has_installations')
                ->label(__('filters.has_installations'))
                ->trueLabel(__('filters.yes'))
                ->falseLabel(__('filters.no'))
                ->queries(
                    true: fn (Builder $query): Builder => $query->has('installations'),
                    false: fn (Builder $query): Builder => $query->doesntHave('installations'),
                    blank: fn (Builder $query): Builder => $query,
                ),
            self::installationCountRange(),
            TernaryFilter::make('has_email')
                ->label(__('filters.has_email'))
                ->trueLabel(__('filters.yes'))
                ->falseLabel(__('filters.no'))
                ->queries(
                    true: fn (Builder $query): Builder => $query->whereNotNull('email')->where('email', '!=', ''),
                    false: fn (Builder $query): Builder => $query->where(fn (Builder $q): Builder => $q->whereNull('email')->orWhere('email', '')),
                    blank: fn (Builder $query): Builder => $query,
                ),
            TernaryFilter::make('has_phone')
                ->label(__('filters.has_phone'))
                ->trueLabel(__('filters.yes'))
                ->falseLabel(__('filters.no'))
                ->queries(
                    true: fn (Builder $query): Builder => $query->whereNotNull('phone')->where('phone', '!=', ''),
                    false: fn (Builder $query): Builder => $query->where(fn (Builder $q): Builder => $q->whereNull('phone')->orWhere('phone', '')),
                    blank: fn (Builder $query): Builder => $query,
                ),
            self::dateRange('created_at', __('customers.fields.created_at')),
            self::dateRange('updated_at', __('filters.updated_at')),
            TrashedFilter::make(),
        ];
    }

    /** Kurulum sayısı için en az / en çok aralığı. */
    private static function installationCountRange(): Filter
    {
        return Filter::make('installations_range')
            ->label(__('filters.installations_range'))
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('min')->label(__('filters.min'))->numeric()->minValue(0),
                    TextInput::make('max')->label(__('filters.max'))->numeric()->minValue(0),
                ]),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when(filled($data['min'] ?? null), fn (Builder $q): Builder => $q->has('installations', '>=', (int) $data['min']))
                ->when(filled($data['max'] ?? null), fn (Builder $q): Builder => $q->has('installations', '<=', (int) $data['max'])))
            ->indicateUsing(function (array $data): array {
                $indicators = [];

                if (filled($data['min'] ?? null)) {
                    $indicators[] = Indicator::make(trans_choice('filters.installations_min', (int) $data['min']))->removeField('min');
                }

                if (filled($data['max'] ?? null)) {
                    $indicators[] = Indicator::make(trans_choice('filters.installations_max', (int) $data['max']))->removeField('max');
                }

                return $indicators;
            });
    }

    /**
     * Verilen tarih kolonu için başlangıç / bitiş aralığı (uçlar dahil).
     *
     * Kolon üzerinde işlev çağrılmaz (whereDate yok): yarı açık aralık karşılaştırması
     * kolon indeksinin kullanılmasını sağlar. Bitiş günü, ertesi günün 00:00'ından küçük olarak
     * alınır; böylece 23:59:59 anındaki kayıt da kapsanır.
     */
    private static function dateRange(string $column, string $label): Filter
    {
        return Filter::make($column.'_range')
            ->label($label)
            ->schema([
                Grid::make(2)->schema([
                    DatePicker::make('from')->label(__('filters.from', ['field' => $label])),
                    DatePicker::make('until')->label(__('filters.until', ['field' => $label])),
                ]),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $q, string $date): Builder => $q->where($column, '>=', Carbon::parse($date)->startOfDay()))
                ->when($data['until'] ?? null, fn (Builder $q, string $date): Builder => $q->where($column, '<', Carbon::parse($date)->addDay()->startOfDay())))
            ->indicateUsing(function (array $data) use ($label): array {
                $indicators = [];

                if ($data['from'] ?? null) {
                    $indicators[] = Indicator::make(__('filters.from', ['field' => $label]).': '.$data['from'])->removeField('from');
                }

                if ($data['until'] ?? null) {
                    $indicators[] = Indicator::make(__('filters.until', ['field' => $label]).': '.$data['until'])->removeField('until');
                }

                return $indicators;
            });
    }

    /**
     * Müşterilerde kullanılan ve adı aramayla eşleşen ülkeler (kod => yerelleştirilmiş ad, en çok 50).
     *
     * @return array<string, string>
     */
    private static function searchCountries(string $search): array
    {
        $names = Countries::options(app()->getLocale());
        $needle = mb_strtolower(trim($search));

        $codes = collect($names)
            ->filter(fn (string $name, string $code): bool => $needle === '' || str_contains(mb_strtolower($name), $needle) || str_contains(mb_strtolower($code), $needle))
            ->keys()
            ->all();

        return Customer::query()
            ->whereIn('country_code', $codes)
            ->distinct()
            ->orderBy('country_code')
            ->limit(self::OPTION_LIMIT)
            ->pluck('country_code')
            ->mapWithKeys(fn (string $code): array => [$code => $names[$code] ?? $code])
            ->all();
    }

    /**
     * Seçili ülke kodlarının görünen adları.
     *
     * @param  array<int, string>  $codes
     * @return array<string, string>
     */
    private static function countryLabels(array $codes): array
    {
        $names = Countries::options(app()->getLocale());

        return collect($codes)->mapWithKeys(fn (string $code): array => [$code => $names[$code] ?? $code])->all();
    }

    /**
     * Müşterilerde kullanılan ve aramayla eşleşen şehirler (en çok 50).
     *
     * @return array<string, string>
     */
    private static function searchCities(string $search): array
    {
        return Customer::query()
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->when(filled($search), fn (Builder $query): Builder => $query->where('city', 'like', '%'.addcslashes($search, '\\%_').'%'))
            ->distinct()
            ->orderBy('city')
            ->limit(self::OPTION_LIMIT)
            ->pluck('city', 'city')
            ->all();
    }
}
