<?php

namespace App\Support\Lang;

use FilesystemIterator;
use Illuminate\Support\Arr;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Filament paket çevirilerinin tamlık denetimi. Referans paketin İngilizce dosyalarıdır; bir dilde
 * eksik kalan anahtar, uygulamanın lang/vendor/{ad alanı}/{dil}/ klasöründeki geçersiz kılmayla
 * tamamlanmış sayılır (Laravel paket dosyasını bu dosyayla birleştirir).
 */
final class VendorLangAudit
{
    public const MISSING_VENDOR_KEY = 'missing_vendor_key';

    /** Paket çevirilerinde referans dil. */
    private const REFERENCE_LOCALE = 'en';

    /**
     * @param  array<string, string>  $namespaces  Çeviri ad alanı => paketin lang klasörü
     * @param  string  $overrideRoot  Geçersiz kılmaların kökü (lang/vendor)
     * @param  string  $packageRoot  Yalnızca bu klasörün altındaki paketler denetlenir
     */
    public function __construct(
        private readonly array $namespaces,
        private readonly string $overrideRoot,
        private readonly string $packageRoot,
    ) {}

    /**
     * @param  list<string>  $locales  Denetlenecek diller
     * @return list<array{type: string, locale: string, group: string, key: string, detail: string}>
     */
    public function run(array $locales): array
    {
        $issues = [];

        foreach ($this->namespaces as $namespace => $path) {
            if (! str_starts_with($path, rtrim($this->packageRoot, '/').'/')) {
                continue;
            }

            foreach ($this->referenceGroups($path) as $group => $file) {
                $reference = $this->flat($file);

                foreach ($locales as $locale) {
                    if ($locale === self::REFERENCE_LOCALE) {
                        continue;
                    }

                    $present = array_merge(
                        $this->flat("{$path}/{$locale}/{$group}.php"),
                        $this->flat("{$this->overrideRoot}/{$namespace}/{$locale}/{$group}.php"),
                    );

                    foreach (array_keys(array_diff_key($reference, $present)) as $key) {
                        $issues[] = [
                            'type' => self::MISSING_VENDOR_KEY,
                            'locale' => $locale,
                            'group' => "{$namespace}::{$group}",
                            'key' => (string) $key,
                            'detail' => 'Paket çevirisi eksik; lang/vendor altında tamamlanmalı',
                        ];
                    }
                }
            }
        }

        return $issues;
    }

    /**
     * Referans dildeki tüm çeviri dosyaları (alt klasörler dahil: `resources/pages/list-records`).
     *
     * @return array<string, string> Grup (klasör yoluyla) => dosya yolu
     */
    private function referenceGroups(string $path): array
    {
        $root = $path.'/'.self::REFERENCE_LOCALE;

        if (! is_dir($root)) {
            return [];
        }

        $groups = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $groups[substr($file->getPathname(), strlen($root) + 1, -4)] = $file->getPathname();
            }
        }

        ksort($groups);

        return $groups;
    }

    /** @return array<string, mixed> Noktalı anahtar => değer; dosya yoksa boş. */
    private function flat(string $file): array
    {
        if (! is_file($file)) {
            return [];
        }

        $lines = require $file;

        return is_array($lines) ? Arr::dot($lines) : [];
    }
}
