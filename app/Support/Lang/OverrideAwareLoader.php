<?php

namespace App\Support\Lang;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Arr;

/**
 * Laravel'in dosya yükleyicisini sarar. Öncelik sırası (yüksekten düşüğe):
 *  1. panelden girilen değer (translation_overrides)
 *  2. dil dosyasındaki değer
 *  3. yedek dil (Translator'ın fallback zinciri; eksik dil -> config locales.fallback)
 *
 * Dosyadaki boş metinler "çevrilmemiş" sayılır ve yedek dile düşer.
 */
final class OverrideAwareLoader implements Loader
{
    public function __construct(
        private readonly Loader $inner,
        private readonly OverrideStore $overrides,
    ) {}

    /** @return array<string, mixed> */
    public function load($locale, $group, $namespace = null): array
    {
        $lines = $this->inner->load($locale, $group, $namespace);

        // Yalnızca uygulamanın kendi grup dosyaları; paket ad alanları ve JSON dosyaları dokunulmaz.
        if ($group === '*' || ($namespace !== null && $namespace !== '*')) {
            return $lines;
        }

        $lines = $this->withoutBlankValues($lines);

        foreach ($this->overrides->forGroup($locale, $group) as $key => $value) {
            Arr::set($lines, $key, $value);
        }

        return $lines;
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->inner->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->inner->addJsonPath($path);
    }

    /** @return array<string, string> */
    public function namespaces(): array
    {
        return $this->inner->namespaces();
    }

    /**
     * @param  array<string, mixed>  $lines
     * @return array<string, mixed>
     */
    private function withoutBlankValues(array $lines): array
    {
        foreach ($lines as $key => $value) {
            if (is_array($value)) {
                $lines[$key] = $this->withoutBlankValues($value);
            } elseif ($value === '') {
                unset($lines[$key]);
            }
        }

        return $lines;
    }
}
