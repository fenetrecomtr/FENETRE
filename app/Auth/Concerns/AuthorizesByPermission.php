<?php

namespace App\Auth\Concerns;

use App\Auth\Permission;
use Illuminate\Support\Facades\Gate;

/**
 * Filament sayfaları için izin kapısı: sayfa yalnızca gerekli izne sahip kullanıcıya açılır
 * (menüde görünür, rota 403 vermez). `canAccess()` her istekte (Livewire dahil) yeniden değerlendirilir.
 */
trait AuthorizesByPermission
{
    /** Sayfayı açmak için gereken izin. */
    abstract protected static function requiredPermission(): Permission;

    public static function canAccess(): bool
    {
        return Gate::allows(static::requiredPermission()->value);
    }
}
