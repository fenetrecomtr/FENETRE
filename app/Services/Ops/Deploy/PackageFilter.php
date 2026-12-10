<?php

namespace App\Services\Ops\Deploy;

/**
 * Dağıtım paketine girmeyen yolları belirler. Kural kaynakları:
 *  - `ops.hygiene.export_ignore` (`.gitattributes` export-ignore ile birebir aynı liste),
 *  - `ops.deploy.package_exclude` (çalışma zamanı, sır ve geliştirme ek dışlamaları).
 * `ops.deploy.package_keep` dışlamalardan önce değerlendirilir.
 *
 * Girdi biçimleri:
 *  - `*` içeren: dosya/dizin adına (yol ayırıcı içeriyorsa tam yola) uygulanan kalıp;
 *  - `.` ile başlayan ad: yolun herhangi bir yerindeki bu adlı öğe (örn. `.DS_Store`, `.git`);
 *  - diğerleri: proje kökünden başlayan yol ve altındaki her şey.
 */
final class PackageFilter
{
    /** @var list<string> */
    private readonly array $patterns;

    /** @var list<string> */
    private readonly array $keep;

    /**
     * @param  list<string>|null  $patterns  Verilmezse yapılandırmadan okunur
     * @param  list<string>|null  $keep
     */
    public function __construct(?array $patterns = null, ?array $keep = null)
    {
        $this->patterns = $patterns ?? array_values(array_unique([
            ...(array) config('ops.hygiene.export_ignore'),
            ...(array) config('ops.deploy.package_exclude'),
        ]));
        $this->keep = $keep ?? array_values(array_filter((array) config('ops.deploy.package_keep'), 'is_string'));
    }

    /** @param  string  $relativePath  Proje köküne göre, `/` ayraçlı yol */
    public function excludes(string $relativePath): bool
    {
        $relativePath = ltrim($relativePath, '/');

        if (in_array($relativePath, $this->keep, true)) {
            return false;
        }

        $name = basename($relativePath);

        foreach ($this->patterns as $pattern) {
            if ($this->matches($pattern, $relativePath, $name)) {
                return true;
            }
        }

        return false;
    }

    private function matches(string $pattern, string $path, string $name): bool
    {
        if (str_contains($pattern, '*')) {
            return str_contains($pattern, '/')
                ? $this->globMatchesPathOrParent($pattern, $path)
                : fnmatch($pattern, $name);
        }

        if (str_starts_with($pattern, '.') && ! str_contains($pattern, '/')) {
            return $this->hasSegment($path, $pattern);
        }

        return $path === $pattern || str_starts_with($path, $pattern.'/');
    }

    /** Kalıp yolun kendisiyle ya da üst dizinlerinden biriyle eşleşiyorsa dışlanır. */
    private function globMatchesPathOrParent(string $pattern, string $path): bool
    {
        $segments = explode('/', $path);

        for ($length = count($segments); $length > 0; $length--) {
            if (fnmatch($pattern, implode('/', array_slice($segments, 0, $length)), FNM_PATHNAME)) {
                return true;
            }
        }

        return false;
    }

    private function hasSegment(string $path, string $segment): bool
    {
        return in_array($segment, explode('/', $path), true);
    }
}
