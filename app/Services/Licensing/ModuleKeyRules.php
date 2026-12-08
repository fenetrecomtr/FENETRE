<?php

namespace App\Services\Licensing;

use App\Models\LicenseModuleRequest;
use App\Models\Module;

/**
 * Modül anahtarı kuralları. Anahtar, lisans API sözleşmesinde (`module/request`, `entitlements`) ERP'nin tanıdığı
 * biçimle birebir aynı olmalıdır: küçük harfle başlar, yalnız küçük harf/rakam/alt çizgi içerir. `core` her lisansa
 * dahildir ve satılamaz. Kullanımdaki (lisansa/plana/talebe bağlı) anahtar değiştirilirse bütün lisansların
 * yetkisi sessizce değişirdi; bu yüzden kilitlidir.
 */
final class ModuleKeyRules
{
    /** `module/request` ucunun ve ERP istemcisinin kabul ettiği anahtar deseni. */
    public const PATTERN = '/^[a-z][a-z0-9_]*$/D';

    /** Satılamayan, her lisansa dahil çekirdek modülün anahtarı. */
    public const CORE = 'core';

    /**
     * Doğrulama kuralları (Filament/Form Request için).
     *
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['regex:'.self::PATTERN, 'not_in:'.self::CORE];
    }

    /** Anahtar kullanımda mı (plan, lisans hibesi ya da talep)? Kullanımdaki anahtar düzenlenemez. */
    public static function isInUse(?Module $module): bool
    {
        if ($module === null || ! $module->exists) {
            return false;
        }

        return $module->plans()->exists()
            || $module->licenseGrants()->exists()
            || LicenseModuleRequest::query()->where('module_id', $module->getKey())->exists();
    }
}
