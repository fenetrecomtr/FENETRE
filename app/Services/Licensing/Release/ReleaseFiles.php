<?php

namespace App\Services\Licensing\Release;

use App\Models\LicenseRelease;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Sürüm paketlerinin saklandığı ÖZEL disk (`releases`; web'den servis edilmez). Dosyalar `{sürüm}/{özgün ad}`
 * yoluyla, orijinal adlarıyla durur; rastgele/özet adlı dosya yoktur.
 */
final class ReleaseFiles
{
    public const DISK = 'releases';

    public function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    /** Sürümün paketi diskte var mı? */
    public function exists(LicenseRelease $release): bool
    {
        return $release->package_path !== null && $this->disk()->exists($release->package_path);
    }

    /** Paketin yerel mutlak yolu (inceleme ve özet hesabı için). */
    public function absolutePath(string $relativePath): string
    {
        return $this->disk()->path($relativePath);
    }

    /** İndirmede gösterilen dosya adı: kayıtlı özgün ad. */
    public function downloadName(LicenseRelease $release): string
    {
        return basename((string) $release->package_path);
    }

    /** Kaynak dosyayı akış olarak özel diske kopyalar (bellekte tutmaz) ve göreli yolunu döndürür. */
    public function store(string $version, string $sourcePath, ?string $originalName): string
    {
        $relative = $version.'/'.$this->safeName($version, $originalName);
        $stream = fopen($sourcePath, 'rb');

        if ($stream === false) {
            throw new RuntimeException('Sürüm paketi okunamadı: kaynak dosya açılamıyor.');
        }

        try {
            $this->disk()->writeStream($relative, $stream);
        } finally {
            fclose($stream);
        }

        return $relative;
    }

    /** Sürümün paketini siler (yoksa sessizce geçer). */
    public function delete(LicenseRelease $release): void
    {
        if ($release->package_path !== null) {
            $this->disk()->delete($release->package_path);
        }
    }

    /** Özgün ad güvenliyse korunur; değilse `{sürüm}.zip` kullanılır. */
    private function safeName(string $version, ?string $originalName): string
    {
        $name = $originalName === null ? '' : basename(str_replace('\\', '/', $originalName));

        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,120}\.zip$/D', $name) === 1 ? $name : $version.'.zip';
    }
}
