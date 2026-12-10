<?php

namespace App\Filament\Widgets\Dashboard\Support;

use App\Support\Dashboard\Direction;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MetricTrend;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Closure;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/**
 * `MetricResult` sonuçlarını Filament istatistik kartlarına çevirir. Tüm kartlar aynı kuralı izler:
 *  - hata    : değer yerine "—" ve "veri alınamadı" açıklaması (gri; sıfır ile KARIŞMAZ),
 *  - boş     : "—" ve "kayıt yok" açıklaması,
 *  - bayat   : değer + "N dk önceki veri" uyarısı (sarı),
 *  - güncel  : değer + (varsa) önceki döneme göre eğilim.
 */
final class MetricPresenter
{
    /**
     * @param  MetricResult<mixed>  $result
     * @param  Closure(mixed): string  $format  Değeri gösterim metnine çevirir.
     */
    public static function stat(string $label, MetricResult $result, Closure $format, Heroicon $icon, string $color = 'primary'): Stat
    {
        $state = WidgetState::of($result);
        $stat = Stat::make($label, $state->hasValue() ? $format($result->value) : '—')->icon($icon);

        return match ($state) {
            WidgetState::Error => $stat->color('gray')->description(__('dashboard_widgets.state.error'))->descriptionIcon(Heroicon::OutlinedExclamationTriangle)->descriptionColor('danger'),
            WidgetState::Empty => $stat->color('gray')->description(__('dashboard_widgets.state.empty'))->descriptionIcon(Heroicon::OutlinedInbox)->descriptionColor('gray'),
            WidgetState::Stale => $stat->color($color)->description(__('dashboard_widgets.state.stale', ['age' => $result->asOf->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE, parts: 1)]))->descriptionIcon(Heroicon::OutlinedClock)->descriptionColor('warning'),
            WidgetState::Ready => self::withTrend($stat->color($color), $result->trend),
        };
    }

    /** Sayıyı arayüz dilinin binlik ayracıyla yazar. */
    public static function number(mixed $value): string
    {
        return (string) Number::format((int) $value, locale: app()->getLocale());
    }

    /**
     * Para birimi başına tutar haritasını tek metne çevirir ("₺1.250,00 · $300.00").
     *
     * @param  array<string, Money>  $totals
     */
    public static function money(array $totals): string
    {
        if ($totals === []) {
            return '—';
        }

        return implode(' · ', array_map(fn (Money $money): string => $money->format(app()->getLocale()), array_values($totals)));
    }

    /**
     * Para tutarlarını bir sayı ile çarpar (örn. MRR x 12 = ARR); hesap `brick/math` ile, float yok.
     *
     * @param  array<string, Money>  $totals
     * @return array<string, Money>
     */
    public static function scaleMoney(array $totals, int $factor): array
    {
        return array_map(
            fn (Money $money): Money => new Money((string) BigDecimal::of($money->amount)->multipliedBy($factor)->toScale(4, RoundingMode::HalfEven), $money->currency),
            $totals,
        );
    }

    /** Eğilim açıklaması: yön okı + yüzde; yön iyi/kötü rengi `upIsGood` ile belirlenir. */
    private static function withTrend(Stat $stat, ?MetricTrend $trend): Stat
    {
        if ($trend === null) {
            return $stat;
        }

        $icon = match ($trend->direction) {
            Direction::Up => Heroicon::OutlinedArrowTrendingUp,
            Direction::Down => Heroicon::OutlinedArrowTrendingDown,
            Direction::Flat => Heroicon::OutlinedMinus,
        };
        $text = $trend->percent === null
            ? __('dashboard_widgets.trend.no_base')
            : __('dashboard_widgets.trend.change', ['percent' => ($trend->direction === Direction::Up ? '+' : '').Number::format((float) $trend->percent, maxPrecision: 2, locale: app()->getLocale())]);

        return $stat->description($text)->descriptionIcon($icon)->descriptionColor($trend->direction === Direction::Flat ? 'gray' : ($trend->isFavourable() ? 'success' : 'danger'));
    }
}
