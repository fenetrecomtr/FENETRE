<?php

namespace Tests\Support;

/** Bileşen görünümünün `@props` bildirimini okuyan test yardımcısı. */
final class BladeProps
{
    /** @return list<string> Bileşenin `@props` adları (yalnız dizinin üst düzeyi). */
    public static function of(string $component): array
    {
        $base = resource_path('views/components/'.str_replace('.', '/', substr($component, 2)));
        $source = (string) file_get_contents(is_file($base.'.blade.php') ? $base.'.blade.php' : $base.'/index.blade.php');
        // Başlık yorumu `@props([...])` örneği taşıyabilir.
        $source = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $source);

        if (! preg_match('/@props\(\[(.*?)\]\)(?=\s)/s', $source, $match)) {
            return [];
        }

        $names = [];
        $depth = 0;
        $expect = false;

        foreach (token_get_all('<?php ['.$match[1].'];') as $token) {
            if ($token === '[') {
                $depth++;
                $expect = $depth === 1;
            } elseif ($token === ']') {
                $depth--;
            } elseif ($token === ',') {
                $expect = $depth === 1;
            } elseif (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING && $expect) {
                $names[] = trim($token[1], '\'"');
                $expect = false;
            }
        }

        return $names;
    }

    /** @return list<string> `components/ui` altındaki her bileşenin Blade adı (katalog parçaları hariç). */
    public static function components(): array
    {
        $names = [];

        foreach (ProjectFiles::in(['resources/views/components/ui'], ['php']) as $path) {
            $relative = substr($path, strlen('resources/views/components/ui/'), -strlen('.blade.php'));

            if (! str_starts_with($relative, 'styleguide/')) {
                $names[] = 'x-ui.'.str_replace('/', '.', (string) preg_replace('#/index$#', '', $relative));
            }
        }

        sort($names);

        return $names;
    }
}
