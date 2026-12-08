<?php

namespace Tests\Support;

use RuntimeException;

/**
 * Testlerin depolama kökü: gerçek `storage/app` (destek ekleri, PWA ikonları, fatura PDF'leri, yedekler) geliştirme verisidir ve
 * testler oraya yazmaz. Uygulama açılmadan önce `LARAVEL_STORAGE_PATH` bu köke çevrilir; böylece disk ayarları, `storage_path()`
 * kullanan sınıflar ve testlerin başlattığı alt süreçler aynı deneme dizinine yazar.
 */
final class TestStorage
{
    /** Proje köküne göre deneme dizini (git ve dağıtım paketi dışında: `storage/framework/testing`). */
    private const DIRECTORY = 'storage/framework/testing/root';

    /** Laravel'in beklediği alt dizinler. */
    private const SKELETON = ['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/testing', 'framework/views', 'logs'];

    public static function path(string $projectRoot): string
    {
        return $projectRoot.'/'.self::DIRECTORY;
    }

    /** Dizini hazırlar ve ortamı oraya yönlendirir (paralel işçiler aynı kökü paylaşır; sahte diskler işçi ekiyle ayrılır). */
    public static function redirect(string $projectRoot): void
    {
        $root = self::path($projectRoot);

        foreach (self::SKELETON as $directory) {
            $path = $root.'/'.$directory;

            if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
                throw new RuntimeException("Test depolama dizini oluşturulamadı: {$path}");
            }
        }

        // `BACKUP_DIRECTORY` verilmiş bir kurulumda yedek diski depolama kökünün dışına çıkar: testlerde boş sayılır.
        foreach (['LARAVEL_STORAGE_PATH' => $root, 'BACKUP_DIRECTORY' => ''] as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $_SERVER[$name] = $value;
        }
    }
}
