<?php

namespace App\Services\Licensing\Release;

use ZipArchive;

/**
 * Yüklenen güncelleme paketini GÜVENLE inceler. Paket hiçbir zaman çıkarılmaz ya da çalıştırılmaz:
 * yalnızca ZIP girişlerinin adları/boyutları okunur ve iki küçük dosya (`update-manifest.json`, sürüm işareti) belleğe alınır.
 *
 * Denetimler: boyut sınırı, giriş sayısı, açılmış boyut ve sıkıştırma oranı (zip bombası), yol kaçışı
 * (`..`, mutlak yol, ters bölü, NUL, sürücü harfi), sembolik bağ, manifest geçerliliği ve korunan yolların silinmemesi,
 * paket içindeki sürüm işaretinin kayıtlı sürümle eşleşmesi.
 */
final class ReleasePackageInspector
{
    public const MANIFEST_ENTRY = 'update-manifest.json';

    /** Sürüm işaretinin okunduğu dosya (uygulamanın sürüm yapılandırması). */
    public const VERSION_ENTRY = 'config/version.php';

    /** Manifest ve sürüm işareti dosyaları bu boyuttan büyükse okunmaz (bellek koruması). */
    private const MAX_SMALL_ENTRY_BYTES = 262144;

    /** Silme listesinde bulunamayacak yollar (ilk yol bölümü ya da önek olarak). */
    private const PROTECTED_PREFIXES = ['storage', 'bootstrap/cache', 'public/storage', 'node_modules', '.git'];

    /** Korunan kök dosyalar. */
    private const PROTECTED_FILES = ['auth.json'];

    private const UNIX_SYMLINK_MODE = 0120000;

    public function inspect(string $absolutePath, string $expectedVersion): PackageInspection
    {
        $size = (int) filesize($absolutePath);
        $sha256 = (string) hash_file('sha256', $absolutePath);

        if ($size > (int) config('licensing.download.max_bytes')) {
            return $this->failed($sha256, $size, [['code' => 'file_too_large']]);
        }

        $zip = new ZipArchive;

        if ($zip->open($absolutePath, ZipArchive::RDONLY) !== true) {
            return $this->failed($sha256, $size, [['code' => 'not_zip']]);
        }

        try {
            $count = $zip->numFiles;

            if ($count === 0) {
                return $this->failed($sha256, $size, [['code' => 'empty_package']]);
            }

            if ($count > (int) config('licensing.inspection.max_entries')) {
                return $this->failed($sha256, $size, [['code' => 'too_many_entries']], $count);
            }

            [$unpacked, $errors] = $this->scanEntries($zip, $count);

            if ($unpacked > (int) config('licensing.inspection.max_unpacked_bytes')) {
                $errors[] = ['code' => 'too_large_unpacked'];
            }

            if ($size > 0 && $unpacked / $size > (int) config('licensing.inspection.max_ratio')) {
                $errors[] = ['code' => 'compression_ratio'];
            }

            [$deletePaths, $manifestErrors] = $this->readManifest($zip);
            $marker = $this->readVersionMarker($zip);

            if ($marker !== null && $marker !== $expectedVersion) {
                $errors[] = ['code' => 'version_mismatch'];
            }

            return new PackageInspection($sha256, $size, $count, $unpacked, $marker, $deletePaths, [...$errors, ...$manifestErrors]);
        } finally {
            $zip->close();
        }
    }

    /**
     * Her girişin adını ve türünü denetler; açılmış toplam boyutu döndürür.
     *
     * @return array{0: int, 1: list<array{code: string, entry?: string}>}
     */
    private function scanEntries(ZipArchive $zip, int $count): array
    {
        $unpacked = 0;
        $errors = [];

        for ($index = 0; $index < $count; $index++) {
            $stat = $zip->statIndex($index);
            $name = $stat['name'] ?? '';
            $unpacked += (int) ($stat['size'] ?? 0);

            if (! $this->isSafePath($name)) {
                $errors[] = ['code' => 'unsafe_entry', 'entry' => $this->label($name)];
            }

            if ($this->isSymlink($zip, $index)) {
                $errors[] = ['code' => 'symlink_entry', 'entry' => $this->label($name)];
            }

            // Tek tek hata listesi sınırsız büyümesin.
            if (count($errors) >= 20) {
                break;
            }
        }

        return [$unpacked, $errors];
    }

    /** Göreli, üst dizine çıkmayan, ters bölü/NUL/sürücü harfi içermeyen yol mu? */
    private function isSafePath(string $name): bool
    {
        if ($name === '' || str_contains($name, "\0") || str_contains($name, '\\') || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) === 1) {
            return false;
        }

        return ! in_array('..', explode('/', $name), true);
    }

    /**
     * Silme listesi için kanonik yol: boş (`a//b`) ya da `.` bölümü içermez (tek sondaki `/` dizin işaretidir).
     * Bu biçimler korunan yol denetimini (`./storage`, `storage//app`) atlatabilir; istemci yolu
     * normalleştirebileceğinden reddedilir.
     */
    private function isCanonicalPath(string $path): bool
    {
        foreach (explode('/', (string) preg_replace('#/$#', '', $path)) as $segment) {
            if ($segment === '' || $segment === '.') {
                return false;
            }
        }

        return true;
    }

    private function isSymlink(ZipArchive $zip, int $index): bool
    {
        $opsys = 0;
        $attributes = 0;

        if (! $zip->getExternalAttributesIndex($index, $opsys, $attributes) || $opsys !== ZipArchive::OPSYS_UNIX) {
            return false;
        }

        return (($attributes >> 16) & 0170000) === self::UNIX_SYMLINK_MODE;
    }

    /**
     * Manifestteki silme listesini okur ve doğrular. Manifest isteğe bağlıdır.
     *
     * @return array{0: list<string>, 1: list<array{code: string, entry?: string}>}
     */
    private function readManifest(ZipArchive $zip): array
    {
        $json = $this->readSmallEntry($zip, self::MANIFEST_ENTRY);

        if ($json === null) {
            return [[], []];
        }

        $manifest = json_decode($json, true);
        $delete = is_array($manifest) ? ($manifest['delete'] ?? []) : null;

        if (! is_array($delete) || ! array_is_list($delete)) {
            return [[], [['code' => 'manifest_invalid']]];
        }

        $paths = [];
        $errors = [];

        foreach ($delete as $path) {
            if (! is_string($path) || ! $this->isSafePath($path)) {
                $errors[] = ['code' => 'manifest_invalid'];

                continue;
            }

            if ($this->isProtected($path)) {
                $errors[] = ['code' => 'manifest_protected', 'entry' => $this->label($path)];

                continue;
            }

            if (! $this->isCanonicalPath($path)) {
                $errors[] = ['code' => 'manifest_invalid'];

                continue;
            }

            $paths[] = $path;
        }

        return [$paths, $errors];
    }

    /** Silme listesinde bulunamayacak (korunan) yol mu? */
    private function isProtected(string $path): bool
    {
        // Büyük/küçük harf duyarsız dosya sistemlerinde `Storage` ve `.ENV` da korunan yolu gösterir.
        $normalized = strtolower(trim($path, '/'));

        if ($normalized === '' || $normalized === '.' || str_starts_with($normalized, '.env') || in_array($normalized, self::PROTECTED_FILES, true)) {
            return true;
        }

        foreach (self::PROTECTED_PREFIXES as $prefix) {
            if ($normalized === $prefix || str_starts_with($normalized, $prefix.'/')) {
                return true;
            }
        }

        // Korunan bir dizinin ÜSTÜNÜ silmek de onu siler (ör. "public" korunan "public/storage"ı kapsar).
        foreach ([...self::PROTECTED_PREFIXES, ...self::PROTECTED_FILES] as $protected) {
            if (str_starts_with($protected, $normalized.'/')) {
                return true;
            }
        }

        return false;
    }

    /** Paketteki `config/version.php` içinden `'current' => 'X.Y.Z'` değerini okur; bulunamazsa null. */
    private function readVersionMarker(ZipArchive $zip): ?string
    {
        $source = $this->readSmallEntry($zip, self::VERSION_ENTRY);

        if ($source !== null && preg_match("/'current'\s*=>\s*'(\d+\.\d+\.\d+)'/", $source, $match) === 1) {
            return $match[1];
        }

        return null;
    }

    private function readSmallEntry(ZipArchive $zip, string $name): ?string
    {
        $stat = $zip->statName($name);

        if ($stat === false || $stat['size'] > self::MAX_SMALL_ENTRY_BYTES) {
            return null;
        }

        $content = $zip->getFromName($name);

        return $content === false ? null : $content;
    }

    /**
     * @param  list<array{code: string, entry?: string}>  $errors
     */
    private function failed(string $sha256, int $size, array $errors, int $entries = 0): PackageInspection
    {
        return new PackageInspection($sha256, $size, $entries, 0, null, [], $errors);
    }

    /** Hata kaydına yazılan yol kısaltılır ve kontrol karakterlerinden arındırılır. */
    private function label(string $path): string
    {
        return mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/u', '?', $path), 0, 120);
    }
}
