<?php

namespace App\Support\Lang;

use Symfony\Component\Finder\Finder;

/**
 * Kaynak koddaki çeviri çağrılarını (__(), trans(), @lang(), Lang::get()) statik olarak tarar.
 * Yalnızca düz metin (sabit) anahtarlar bulunur; birleştirilerek üretilen dinamik anahtarlar kapsam dışıdır.
 */
final class KeyUsageScanner
{
    /** Taranan klasörler (proje köküne göre). */
    private const DIRECTORIES = ['app', 'resources/views', 'routes', 'config', 'database'];

    private const PATTERN = '/(?:(?<![\w$>:])(?:__|trans|trans_choice)|@lang|\bLang::(?:get|choice|has))\(\s*([\'"])([a-z][a-z0-9_-]*(?:\.[A-Za-z0-9_-]+)+)\1/';

    /** @param  string|null  $root  Taranacak proje kökü; verilmezse uygulama kökü. */
    public function __construct(private readonly ?string $root = null) {}

    /**
     * @return list<array{file: string, line: int, key: string}>
     */
    public function scan(): array
    {
        $root = rtrim($this->root ?? base_path(), '/');

        $directories = array_values(array_filter(
            array_map(fn (string $dir): string => $root.'/'.$dir, self::DIRECTORIES),
            'is_dir',
        ));

        if ($directories === []) {
            return [];
        }

        $usages = [];

        foreach (Finder::create()->files()->in($directories)->name('*.php') as $file) {
            foreach (file($file->getPathname()) ?: [] as $index => $line) {
                if (preg_match_all(self::PATTERN, $line, $matches)) {
                    foreach ($matches[2] as $key) {
                        $usages[] = [
                            'file' => ltrim(str_replace($root, '', $file->getPathname()), '/'),
                            'line' => $index + 1,
                            'key' => $key,
                        ];
                    }
                }
            }
        }

        return $usages;
    }
}
