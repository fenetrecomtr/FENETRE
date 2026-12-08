<?php

namespace App\Services\Ops\Backup;

/**
 * Bir yedek üreticisinin çıktısı: sıkıştırılmış (henüz şifrelenmemiş) dosyanın yolu ve doğrulama için kayıt altına
 * alınan ölçüler. Tablo sayıları yalnız veritabanı yedeğinde doludur.
 */
final readonly class BackupArtifact
{
    /**
     * @param  array<string, int>  $countsBefore  Dökümden önceki tablo satır sayıları
     * @param  array<string, int>  $countsAfter  Dökümden sonraki tablo satır sayıları
     */
    public function __construct(
        public string $path,
        public string $extension,
        public array $countsBefore = [],
        public array $countsAfter = [],
    ) {}
}
