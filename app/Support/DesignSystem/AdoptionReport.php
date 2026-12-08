<?php

namespace App\Support\DesignSystem;

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

/**
 * Tasarım sistemi benimsenme ölçümü: ürün görünümlerinde dizin başına `x-ui.*` bileşen çağrısı sayısı, elle yazılmış ham etiket
 * sayısı ve satır içi stil sayısı. Hedef: ham etiket ve satır içi stil 0 (kalanlar `DesignSystemAdoptionTest` istisna tablosundadır).
 * Kural kapısı testtir; bu rapor ilerlemeyi göstermek içindir (`php artisan design:adoption`).
 */
final class AdoptionReport
{
    /** Ürün olmayan görünüm yolları (panel ve tasarım sisteminin kendisi); testtekiyle aynı küme. */
    private const NOT_PRODUCT = [
        'filament', 'panel', 'ds', 'components', 'livewire/search', 'auth/profile-sessions.blade.php', 'pwa/settings-', 'pwa/panel-head.blade.php', 'pwa/offline.blade.php',
    ];

    private const RAW_TAGS = 'button|input|select|textarea|table|thead|tbody|tfoot|tr|th|td|dialog|details|summary|label|fieldset|legend|img|picture|a|iframe|video|audio|progress|meter|output';

    /**
     * @return array<string, array{files: int, components: int, raw: int, styles: int}> Üst dizin => sayılar
     */
    public function byDirectory(?string $viewsPath = null): array
    {
        $root = $viewsPath ?? resource_path('views');
        $report = [];

        foreach (Finder::create()->files()->in($root)->name('*.php') as $file) {
            $relative = ltrim(substr($file->getPathname(), strlen($root)), '/');

            if ($this->isExcluded($relative)) {
                continue;
            }

            $source = (string) preg_replace(['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s', '/@php\b.*?@endphp/s', '/<script\b.*?<\/script>/is', '/\{\{.*?\}\}/s', '/\{!!.*?!!\}/s'], '', File::get($file->getPathname()));
            $directory = str_contains($relative, '/') ? explode('/', $relative)[0] : '(kök)';
            $row = $report[$directory] ?? ['files' => 0, 'components' => 0, 'raw' => 0, 'styles' => 0];

            $row['files']++;
            $row['components'] += preg_match_all('/<x-(?:ui|sys)\./', $source);
            $row['raw'] += preg_match_all('/<(?:'.self::RAW_TAGS.')(?=[\s>\/])(?![^>]*type\s*=\s*["\']hidden["\'])/i', $source);
            $row['styles'] += preg_match_all('/(?<![\w:-])style\s*=\s*["\']|<style\b/i', $source);
            $report[$directory] = $row;
        }

        ksort($report);

        return $report;
    }

    private function isExcluded(string $relative): bool
    {
        foreach (self::NOT_PRODUCT as $prefix) {
            if ($relative === $prefix || str_starts_with($relative, rtrim($prefix, '/').'/') || (str_ends_with($prefix, '-') && str_starts_with($relative, $prefix))) {
                return true;
            }
        }

        return false;
    }
}
