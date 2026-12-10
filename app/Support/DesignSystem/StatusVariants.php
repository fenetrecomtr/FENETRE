<?php

namespace App\Support\DesignSystem;

use Illuminate\Support\Facades\Lang;

/**
 * Durum anlamı taşıyan bileşenlerin (uyarı, çağrı kutusu, toast) ortak varyant tablosu.
 *
 * Aynı anlam her bileşende aynı ikonu ve aynı ekran okuyucu önekini kullanır; tablo tek yerde durur.
 * Nötr varyantın ikonu bileşene göre değiştiği için çağıran `$neutralIcon` verir.
 */
final class StatusVariants
{
    /** Anlam taşıyan varyantların Heroicons adı. */
    private const ICONS = [
        'info' => 'information-circle',
        'success' => 'check-circle',
        'warning' => 'exclamation-triangle',
        'destructive' => 'x-circle',
    ];

    /** Anlam taşıyan varyantların ekran okuyucu öneki için dil anahtarı. */
    private const PREFIX_KEYS = [
        'info' => 'ds_data.alert_info',
        'success' => 'ds_data.alert_success',
        'warning' => 'ds_data.alert_warning',
        'destructive' => 'ds_data.alert_danger',
    ];

    /**
     * Varyantın ikon adını döndürür.
     *
     * @param  string  $neutralIcon  Nötr varyant (default/note) için bileşenin kendi ikonu
     */
    public static function icon(string $variant, string $neutralIcon): string
    {
        return self::ICONS[$variant] ?? $neutralIcon;
    }

    /**
     * Varyantın ekran okuyucu önekini döndürür; nötr varyantta null.
     */
    public static function prefix(string $variant): ?string
    {
        return isset(self::PREFIX_KEYS[$variant]) ? Lang::string(self::PREFIX_KEYS[$variant]) : null;
    }
}
