<?php

namespace App\Listeners;

use App\Settings\GeneralSettings;
use App\Settings\PanelSettings;
use App\Settings\SeoSettings;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SeoEpoch;
use Spatie\LaravelSettings\Events\SettingsSaved;

/** Genel, SEO, site veya panel ayarları kaydedilince GEO/SEO çıktılarının ve çizilmiş site sayfalarının önbellek sayacını artırır. */
final class BumpSeoEpochOnSettingsSaved
{
    public function handle(SettingsSaved $event): void
    {
        if ($event->settings instanceof GeneralSettings || $event->settings instanceof SeoSettings || $event->settings instanceof SiteSettings || $event->settings instanceof PanelSettings) {
            SeoEpoch::bump();
        }
    }
}
