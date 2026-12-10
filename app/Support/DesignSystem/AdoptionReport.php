<?php

namespace App\Support\DesignSystem;

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

/**
 * Tasarım sistemi benimsenme ölçümü: ürün görünümlerinde dizin başına `x-ui.*` bileşen çağrısı sayısı, elle yazılmış ham etiket
 * sayısı ve satır içi stil sayısı. Hedef: ham etiket ve satır içi stil 0 (kalanlar `DesignSystemAdoptionTest` istisna tablosundadır).
 * Kural kapısı testtir; bu rapor ilerlemeyi göstermek içindir (`php artisan design:adoption`). Gerekçeli istisnalar sayıma girmez.
 */
final class AdoptionReport
{
    /**
     * Ürün olmayan görünüm yolları (yönetim paneli ve DS'nin kendisi); proje köküne göreli. `DesignSystemAdoptionTest` aynı
     * kümeyi buradan okur: rapor ile kural kapısı ayrışamaz.
     */
    public const NOT_PRODUCT = [
        'resources/views/filament', 'resources/views/panel', 'resources/views/ds', 'resources/views/components/ui',
        'resources/views/livewire/search', 'resources/views/auth/profile-sessions.blade.php',
        'resources/views/pwa/settings-health.blade.php', 'resources/views/pwa/settings-preview.blade.php',
        'resources/views/pwa/panel-head.blade.php', 'resources/views/pwa/offline.blade.php',
        // Bağımsız yüzey ilkelleri: uygulama CSS'i yüklenemeyen sayfalar (`public/errors/errors.css`) için `x-ui.*` karşılığı.
        'resources/views/components/sys',
    ];

    /**
     * Gerekçeli istisna dosyaları: dosya => [kural kodları, gerekçe]. Kendi başına çizilen belge/e-posta/XML yüzeyleridir; ham
     * etiket sayımına girmezler, böylece `--fail-on-raw` yalnız gerçek ihlalde düşer. Tablo yalnız küçülür.
     */
    public const EXCEPTIONS = [
        'resources/views/billing/invoices/document.blade.php' => [['R1', 'R2', 'R3', 'R4', 'R10'], 'Yazdırılan/PDF fatura belgesi tek başına çizilir (uygulama CSS\'i yok, <style> ve tablo şart); renkleri OutputPaletteTest ile token\'a bağlıdır'],
        'resources/views/comms/mail/layout.blade.php' => [['R1', 'R2'], 'E-posta istemcileri CSS değişkeni, sınıf ve <style> okumaz: tablo düzeni ve satır içi stil şart; değerler MailPalette ile token\'dan derlenir (ham renk yok)'],
        'resources/views/status/feed/atom.blade.php' => [['R1'], 'Atom XML beslemesi (HTML değil): <summary> bir XML öğesidir'],
    ];

    /** HTML'de doğrudan yazılamayan etiketler (DS bileşenleri vardır). */
    public const RAW_TAGS = 'form|button|input|select|textarea|table|thead|tbody|tfoot|tr|th|td|dialog|details|summary|label|fieldset|legend|img|picture|a|iframe|video|audio|progress|meter|output';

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
        $path = 'resources/views/'.$relative;

        if (array_key_exists($path, self::EXCEPTIONS)) {
            return true;
        }

        foreach (self::NOT_PRODUCT as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
