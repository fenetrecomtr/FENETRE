<?php

namespace Tests\Feature\Lang;

use Illuminate\Filesystem\Filesystem;

/** Testler için geçici bir proje kökü (lang/ + config/ + taranacak kod) oluşturur. */
final class LangFixture
{
    /**
     * @param  array<string, array<string, array<string, mixed>>>  $lang  dil => grup => satırlar
     * @param  array<string, string>  $code  proje köküne göre yol => dosya içeriği
     * @return string Geçici kök klasör
     */
    public static function make(array $lang, array $code = []): string
    {
        $root = sys_get_temp_dir().'/lang-fixture-'.bin2hex(random_bytes(6));
        $files = new Filesystem;

        foreach ($lang as $locale => $groups) {
            foreach ($groups as $group => $lines) {
                $files->ensureDirectoryExists("{$root}/lang/{$locale}");
                $files->put("{$root}/lang/{$locale}/{$group}.php", '<?php return '.var_export($lines, true).';');
            }
        }

        foreach ($code as $path => $contents) {
            $files->ensureDirectoryExists(dirname("{$root}/{$path}"));
            $files->put("{$root}/{$path}", $contents);
        }

        return $root;
    }

    public static function cleanup(string $root): void
    {
        (new Filesystem)->deleteDirectory($root);
    }
}
