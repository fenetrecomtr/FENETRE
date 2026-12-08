<?php

namespace App\Support\Lang;

use Illuminate\Support\Arr;

/** lang/{dil}/*.php dosyalarını düz (noktalı anahtar => metin) biçimde okur. */
final class LangFiles
{
    /** Laravel'in paket çeviri geçersiz kılmalarını tuttuğu ayrılmış klasör; dil klasörü değildir. */
    public const VENDOR_DIRECTORY = 'vendor';

    /** @param  string|null  $root  Dil klasörlerinin kökü; verilmezse uygulamanın lang/ klasörü. */
    public function __construct(private readonly ?string $root = null) {}

    /** Kök klasör veya verilen dilin klasörü. */
    public function path(string $locale = ''): string
    {
        return rtrim(($this->root ?? lang_path()).'/'.$locale, '/');
    }

    /** @return list<string> Dilin grup (dosya) adları, sıralı. */
    public function groups(string $locale): array
    {
        $groups = array_map(
            fn (string $path): string => basename($path, '.php'),
            glob($this->path($locale).'/*.php') ?: [],
        );
        sort($groups);

        return $groups;
    }

    /** @return list<string> lang/ altında bulunan dil klasörleri (lang/vendor hariç). */
    public function localeDirectories(): array
    {
        $directories = array_values(array_filter(
            array_map('basename', glob($this->path().'/*', GLOB_ONLYDIR) ?: []),
            fn (string $directory): bool => $directory !== self::VENDOR_DIRECTORY,
        ));
        sort($directories);

        return $directories;
    }

    /** @return array<string, string> Noktalı anahtar => metin (yalnızca metin değerleri). */
    public function flat(string $locale, string $group): array
    {
        $path = $this->path("{$locale}/{$group}.php");

        if (! is_file($path)) {
            return [];
        }

        $lines = require $path;

        if (! is_array($lines)) {
            return [];
        }

        return array_filter(Arr::dot($lines), 'is_string');
    }
}
