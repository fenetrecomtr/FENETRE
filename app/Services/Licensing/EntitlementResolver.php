<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\ModuleGrantEffect;
use App\Models\License;
use App\Models\LicenseModule;

/**
 * ERP'ye gidecek modül anahtarları: plan modülleri + geçerli `grant` satırları - geçerli `deny` satırları.
 * Yalnızca aktif ve silinmemiş modüller girer; `core` ASLA gönderilmez. Önbellek yoktur: günde birkaç çağrı
 * için yanlış önbellek riski almaya değmez, plan değişikliği ertesi kontrolde kendiliğinden yansır.
 */
final class EntitlementResolver
{
    /** ERP çekirdeği her lisansta bulunur; liste dışında tutulur. */
    private const CORE_KEY = 'core';

    /** @return list<string> Sıralı ve benzersiz modül anahtarları. */
    public function keysFor(License $license): array
    {
        $included = $license->plan->modules()->where('is_active', true)->pluck('key');

        $exceptions = $license->modules()->with('module')->get()
            ->filter(fn (LicenseModule $row): bool => $row->isInEffect() && $row->module?->is_active === true);

        $granted = $exceptions->where('effect', ModuleGrantEffect::Grant)->map(fn (LicenseModule $row): string => $row->module->key);
        $denied = $exceptions->where('effect', ModuleGrantEffect::Deny)->map(fn (LicenseModule $row): string => $row->module->key);

        return $included->merge($granted)
            ->diff($denied)
            ->reject(fn (string $key): bool => $key === self::CORE_KEY)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
