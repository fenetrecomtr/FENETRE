<?php

namespace App\Livewire\Dashboard;

use App\Enums\Currency;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Throwable;

/**
 * Kontrol paneli süzgeç çubuğunun form durumu ile `DashboardFilter` arasındaki tek dönüştürücü.
 *
 * Form durumu istemci kontrollüdür (Livewire + URL); bu yüzden her değer burada doğrulanır: bilinmeyen dönem,
 * bozuk tarih, bitişi başlangıçtan önce olan ya da izin verilen en uzun süreyi aşan özel aralık sessizce
 * reddedilmez, çağırana hata anahtarı olarak bildirilir ve görüntü yedek süzgeçle çalışır.
 */
final class FilterState
{
    /**
     * Form durumuna çevrilmiş (tarihler `Y-m-d`, para birimi boş metin = tümü) süzgeç.
     *
     * @return array{preset: string, from: string, to: string, currency: string}
     */
    public static function toArray(DashboardFilter $filter): array
    {
        return [
            'preset' => $filter->preset->value,
            'from' => $filter->from->toDateString(),
            'to' => $filter->to->subDay()->toDateString(),
            'currency' => $filter->currency->value ?? '',
        ];
    }

    /**
     * Form durumundan süzgeç üretir; geçersizse yedek süzgeci döndürür.
     *
     * @param  array<string, mixed>|null  $state
     */
    public static function resolve(?array $state, DashboardFilter $fallback): DashboardFilter
    {
        if ($state === null || $state === []) {
            return $fallback;
        }

        $currency = self::currency($state['currency'] ?? null);
        $preset = DashboardRangePreset::tryFrom((string) ($state['preset'] ?? ''));

        if ($preset === null) {
            return $fallback;
        }

        if ($preset !== DashboardRangePreset::Custom) {
            return DashboardFilter::forPreset($preset, $currency);
        }

        if (self::blank($state['from'] ?? null) || self::blank($state['to'] ?? null)) {
            return $fallback;
        }

        try {
            return DashboardFilter::custom(
                CarbonImmutable::parse((string) $state['from']),
                CarbonImmutable::parse((string) $state['to']),
                $currency,
            );
        } catch (Throwable) {
            return $fallback;
        }
    }

    /**
     * Özel aralığın neden geçersiz olduğunu söyleyen dil anahtarı (`dashboard_widgets.filters.errors.*`); geçerliyse null.
     *
     * @param  array<string, mixed>|null  $state
     */
    public static function error(?array $state): ?string
    {
        if (($state['preset'] ?? null) !== DashboardRangePreset::Custom->value) {
            return null;
        }

        if (self::blank($state['from'] ?? null) || self::blank($state['to'] ?? null)) {
            return 'range_missing';
        }

        try {
            $from = CarbonImmutable::parse((string) $state['from']);
            $to = CarbonImmutable::parse((string) $state['to']);
        } catch (Throwable) {
            return 'range_missing';
        }

        try {
            DashboardFilter::custom($from, $to);
        } catch (InvalidArgumentException) {
            return $to->lessThan($from) ? 'range_reversed' : 'range_too_long';
        }

        return null;
    }

    /** Tarih alanı boş mu? (Boş metin `parse` ile "şimdi" olurdu; bu yüzden ayrıca denetlenir.) */
    private static function blank(mixed $value): bool
    {
        return ! is_string($value) || trim($value) === '';
    }

    private static function currency(mixed $value): ?Currency
    {
        return is_string($value) && $value !== '' ? Currency::tryFrom($value) : null;
    }
}
