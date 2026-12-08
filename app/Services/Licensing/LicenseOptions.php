<?php

namespace App\Services\Licensing;

/**
 * Lisans sunucusunun iş kuralı ayarları. Servisler değerleri yalnızca bu sözleşmeden okur;
 * böylece kaynak (yapılandırma dosyası ya da panel ayar sınıfı) servislere dokunmadan değiştirilebilir.
 */
interface LicenseOptions
{
    /** Lisansta `grace_days` boşken kullanılan ERP tolerans süresi (gün). */
    public function defaultGraceDays(): int;

    /** Yeni lisansın varsayılan azami alan adı bağı sayısı. */
    public function defaultMaxActivations(): int;

    /** Modül satın alma adresi; yalnızca geçerli bir https adresi döner, aksi halde null. */
    public function purchaseUrl(): ?string;

    /** İmzalı paket indirme bağının ömrü (dakika). */
    public function downloadLinkTtlMinutes(): int;

    /** 24 saatte bu kadar farklı alan adı reddedilirse paylaşım şüphesi bildirilir. */
    public function sharingAlertThreshold(): int;

    /** Paylaşım şüphesinde lisans otomatik askıya alınsın mı? */
    public function autoSuspendOnSharing(): bool;

    /** Süresi dolan lisansa tanınan ek tolerans (gün). */
    public function renewalCourtesyDays(): int;

    /** İstek günlüğü saklama süresi (gün). */
    public function checkLogRetentionDays(): int;
}
