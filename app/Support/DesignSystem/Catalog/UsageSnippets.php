<?php

namespace App\Support\DesignSystem\Catalog;

use Illuminate\Support\Facades\Blade;

/**
 * Kopyalanabilir kullanım parçacıkları: bileşen ailesi başına tek Blade dosyası (`resources/views/ds/snippets/<aile>.blade.php`).
 * Parçacık bağımsızdır (değişken, katalog sınıfı ya da katalog çevirisi okumaz); ekranda gösterilen kod ile çizilen örnek aynı
 * dosyadır. Örnek metinleri İngilizce düz yazıdır: ürün görünümünde dil anahtarıyla değiştirilir.
 */
final class UsageSnippets
{
    /**
     * Sayfanın tamamını sahiplenen aileler (sabit konum, genel kısayol, H1, odak taşıma, tam genişlik section): katalog sayfasının
     * içine çizilmez, aynı dosya kendi sayfasında açılır.
     */
    private const OWN_PAGE = [
        'app-shell', 'auth-layout', 'auth-visual', 'command-palette', 'consent-banner', 'error-summary', 'footer', 'header', 'install-prompt',
        'language-suggestion', 'mobile-menu', 'page-header', 'skip-link', 'status-banner', 'tab-bar', 'toaster',
    ];

    public function __construct(private readonly ?string $directory = null) {}

    public function path(string $family): string
    {
        return ($this->directory ?? resource_path('views/ds/snippets')).'/'.ComponentFamilies::slug($family).'.blade.php';
    }

    /** Parçacığın kaynağı; ailenin parçacığı yoksa null. */
    public function code(string $family): ?string
    {
        $path = $this->path($family);

        return is_file($path) ? rtrim(str_replace("\r\n", "\n", (string) file_get_contents($path)), "\n") : null;
    }

    public function needsOwnPage(string $family): bool
    {
        return str_starts_with($family, 'section.') && $family !== 'section.shared.b-actions' || in_array($family, self::OWN_PAGE, true);
    }

    /** Parçacığın tek başına derlenmiş çıktısı: hiçbir sayfa verisi verilmez. */
    public function render(string $family): ?string
    {
        $code = $this->code($family);

        return $code === null ? null : Blade::render($code, deleteCachedView: false);
    }
}
