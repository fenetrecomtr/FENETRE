<?php

namespace App\Services\Ops\Backup;

use Illuminate\Support\Facades\Storage;

/**
 * Yedek dosyalarının yaşadığı özel disk. Yedekler yerel bir sürücüde, yalnız sahibinin erişebildiği (0700) bir
 * dizinde durur; web'den sunulmaz ve panelden indirilmez. Kayıtlarda yalnız dosya adı saklanır, tam yol buradan türer.
 */
final class BackupStorage
{
    private const DIRECTORY_MODE = 0700;

    private const FILE_MODE = 0600;

    public function __construct(private readonly BackupSettings $settings) {}

    /** Yedek dizininin mutlak yolu; yoksa oluşturur ve izni sıkılaştırır. */
    public function directory(): string
    {
        $disk = $this->settings->disk();

        if (config("filesystems.disks.{$disk}.driver") !== 'local') {
            throw BackupException::because('disk_not_local');
        }

        $directory = rtrim(Storage::disk($disk)->path(''), '/');

        if (! is_dir($directory) && ! @mkdir($directory, self::DIRECTORY_MODE, true) && ! is_dir($directory)) {
            throw BackupException::because('disk_unavailable');
        }

        @chmod($directory, self::DIRECTORY_MODE);

        return $directory;
    }

    /** Yedek dosyasının mutlak yolu. Ad yalnız güvenli karakterler içerebilir (dizin gezintisi engellenir). */
    public function path(string $fileName): string
    {
        if (preg_match('/^[A-Za-z0-9._-]+$/D', $fileName) !== 1 || str_contains($fileName, '..')) {
            throw BackupException::because('invalid_file_name');
        }

        return $this->directory().'/'.$fileName;
    }

    /** Geçici çalışma dizini (çözülmüş döküm vb.) yedek dizininin altındadır ve her zaman 0700'dür. */
    public function temporaryDirectory(): string
    {
        $directory = $this->directory().'/.tmp';

        if (! is_dir($directory) && ! @mkdir($directory, self::DIRECTORY_MODE, true) && ! is_dir($directory)) {
            throw BackupException::because('disk_unavailable');
        }

        return $directory;
    }

    /** Dosyayı güvenli izne alır. */
    public function secure(string $path): void
    {
        @chmod($path, self::FILE_MODE);
    }

    /** Yedek dosyasını ve yanındaki manifestini siler (yoksa sessizce geçer). */
    public function delete(string $fileName): void
    {
        foreach ([$this->path($fileName), $this->manifestPath($fileName)] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /** Yedek dosyasının manifest yolu. */
    public function manifestPath(string $fileName): string
    {
        return $this->path($fileName).'.manifest.json';
    }
}
