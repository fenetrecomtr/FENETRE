<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Yönetim panelinin kendisine ait ayarlar. Değiştirme yalnız `App\Services\Panel\PanelPathManager` üzerinden yapılır
 * (doğrulama, ayna dosyası, önbellek ve günlük adımları orada); okuma için `App\Support\Panel\PanelPath` kullanılır.
 */
class PanelSettings extends Settings
{
    /** Panelin ilk yol parçası (eğik çizgisiz, örn. `admin`). */
    public string $path;

    public static function group(): string
    {
        return 'panel';
    }
}
