<?php

namespace App\Auth\Concerns;

use App\Auth\Permission;
use Illuminate\Support\Facades\Gate;

/**
 * Kontrol paneli bileşenleri için izin kapısı: yetkisiz kullanıcıda bileşen hiç çizilmez
 * ve verisi hesaplanmaz (`canView()` false iken Filament bileşeni oluşturmaz).
 *
 * Kapı her Livewire isteğinde yeniden sorulur (`boot` kancası): açık sekmede izin matrisi değişirse yenileme/yoklama
 * isteği 403 alır, izni düşen kullanıcı alanın verisini almaya devam edemez.
 */
trait AuthorizesWidgetByPermission
{
    /** Bileşeni görmek için gereken izin. */
    abstract protected static function requiredPermission(): Permission;

    /** Livewire yaşam döngüsü: her istekte (ilk çizim, yenileme, yoklama) bileşen yetkisini yeniden doğrular. */
    public function bootAuthorizesWidgetByPermission(): void
    {
        abort_unless(static::canView(), 403);
    }

    public static function canView(): bool
    {
        return Gate::allows(static::requiredPermission()->value);
    }
}
