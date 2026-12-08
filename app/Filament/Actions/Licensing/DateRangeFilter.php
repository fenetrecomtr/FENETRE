<?php

namespace App\Filament\Actions\Licensing;

use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Tarih kolonu için başlangıç/bitiş aralığı filtresi (uçlar dahil). Kolon üzerinde işlev çağrılmaz;
 * yarı açık aralık karşılaştırması indeksin kullanılmasını sağlar.
 */
final class DateRangeFilter
{
    public static function make(string $column, string $label): Filter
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
}
