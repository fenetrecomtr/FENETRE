<?php

namespace Tests\Feature\Licensing\Release\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Sürüm paketi testlerinin ortak kurulumu: geçici ZIP üretimi ve özel `releases` diskinin sahtesi.
 * Üretilen dosyalar test sonunda silinir; hiçbir paket depoya girmez.
 */
trait BuildsPackages
{
    protected string $packageDirectory;

    protected function bootPackages(): void
    {
        Storage::fake('releases');
        // Eski testler kullanıcısız yayımlar; iki kişi kuralı kendi testlerinde açıkça açılır.
        config(['licensing.release.require_two_person' => false]);
        $this->packageDirectory = sys_get_temp_dir().'/license-packages-'.Str::lower(Str::random(12));
        mkdir($this->packageDirectory, 0700, true);
    }

    protected function shutdownPackages(): void
    {
        if (isset($this->packageDirectory) && is_dir($this->packageDirectory)) {
            File::deleteDirectory($this->packageDirectory);
        }
    }

    /**
     * Güncelleme paketi üretir. `$files`: ad => içerik. Sürüm işareti (`config/version.php`) `$version` ile yazılır.
     *
     * @param  array<string, string>  $files
     */
    protected function buildPackage(string $version = '1.1.0', array $files = [], ?string $name = null, bool $withMarker = true): string
    {
        $path = $this->packageDirectory.'/'.($name ?? $version.'.zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($withMarker) {
            $zip->addFromString('config/version.php', "<?php\n\nreturn ['current' => '{$version}'];\n");
        }

        $zip->addFromString('app/Example.php', "<?php\n// {$version}\n");

        foreach ($files as $entry => $content) {
            $zip->addFromString($entry, $content);
        }

        $zip->close();

        return $path;
    }

    /** Sembolik bağ girişi taşıyan paket. */
    protected function buildSymlinkPackage(string $version = '1.1.0'): string
    {
        $path = $this->packageDirectory.'/symlink-'.$version.'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('config/version.php', "<?php\n\nreturn ['current' => '{$version}'];\n");
        $zip->addFromString('link', '/etc/passwd');
        $zip->setExternalAttributesName('link', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $zip->close();

        return $path;
    }
}
