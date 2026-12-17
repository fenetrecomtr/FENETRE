<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Panelden yönetilen genel site ayarları. */
class GeneralSettings extends Settings
{
    /** Haftanın günleri; çalışma saatleri satırları her zaman bu sırayla tutulur. */
    public const WEEK_DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public string $brand_name;

    public string $site_name;

    public ?string $site_url;

    /** E.164 biçiminde (örn. +905000000000). */
    public ?string $phone;

    /** E.164 biçiminde. */
    public ?string $whatsapp;

    public ?string $support_email;

    /** Canlı destek (sohbet) sayfasının tam adresi (http/https); boşsa iletişim sayfasında gösterilmez. */
    public ?string $live_support_url;

    public ?string $address;

    /**
     * Haftalık çalışma saatleri: her gün için {day, is_open, opens_at, closes_at} ("HH:MM").
     * Docblock tipi eklenmez: spatie/laravel-settings docblock'taki iç tipleri cast olarak çözmeye çalışır
     * (phpstan.neon'daki istisna bu yüzden vardır).
     */
    public array $working_hours;

    public static function group(): string
    {
        return 'general';
    }
}
