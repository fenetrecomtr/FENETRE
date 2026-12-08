<?php

namespace Tests\Acceptance;

/**
 * Kabul matrisi: kayıt dosyasındaki (fenetrecomtr.md) her maddenin kabul kimliği, otomatik kanıtı ve durumu.
 * `tests/Acceptance/*Test.php` içindeki `it('[KİMLİK] ...')` etiketleri bu kimliklerle birebir eşleşir;
 * `MatrixIntegrityTest` eşleşmeyi, madde sayısını ve kanıt dosyalarının varlığını denetler.
 * Durum değerleri: `pass` (Geçti), `partial` (Kısmı), `fail` (Kaldı).
 */
final class AcceptanceMatrix
{
    public const PASS = 'pass';

    public const PARTIAL = 'partial';

    public const FAIL = 'fail';

    /**
     * @return array<string, array{source: string, title: string, tags: list<string>, evidence: list<string>, status: string, note: string}>
     */
    public static function all(): array
    {
        $rules = [
            'R1' => ['Kural 1', 'Proje klasörü yalnız kendi dizini, tek Laravel uygulaması', ['R1'], ['tests/Architecture/FolderHygieneTest.php']],
            'R2' => ['Kural 2', 'ERP ile sıfır bağ (kod, ayar, kimlik, symlink)', ['R2'], ['tests/Architecture/ErpIsolationTest.php']],
            'R3' => ['Kural 3', 'Port 1113 sabit; yardımcı portlar ERP ile çakışmaz', ['R3'], ['config/ops.php']],
            'R4' => ['Kural 4', 'Ayrı veritabanı', ['R4'], ['tests/Architecture/TestSafetyTest.php']],
            'R5' => ['Kural 5', 'Aynı teknoloji yığını, kendi composer/package dosyaları', ['R5'], ['composer.json', 'package.json']],
            'R6' => ['Kural 6', 'Sharp + Compact teması, kimlik bilgisi depoda yok', ['R6', 'TH'], ['tests/Feature/Panel/AppearanceTest.php']],
            'R7' => ['Kural 7', 'Laravel Boost + Filament Blueprint', ['R7'], ['boost.json']],
            'R8' => ['Kural 8', 'Marka/alan adı koda yazılmaz', ['R8'], ['tests/Architecture/NoBrandLiteralsTest.php']],
            'R9' => ['Kural 9', 'Yönetim dosyaları ana dizinde, proje kodu ana dizine girmez', ['R9'], ['tests/Architecture/FolderHygieneTest.php']],
            'R10' => ['Kural 10', 'Yasaklı paket/çerçeve yok, emoji yok', ['R10'], ['tests/Architecture/ForbiddenStackTest.php', 'tests/Architecture/NoEmojiTest.php']],
            'R11' => ['Kural 11', 'ERP uyumu yalnız HTTP sözleşmesi', ['R11', 'L6', 'C13'], ['tests/Contract/License/ResponseSchemaTest.php', 'tests/ErpLive/HarnessGuardsTest.php']],
            'R12' => ['Kural 12', 'Klasör temizliği: yalnız README.md', ['R12'], ['tests/Architecture/FolderHygieneTest.php']],
        ];

        $items = [];

        foreach ($rules as $id => [$source, $title, $tags, $evidence]) {
            $items[$id] = self::item($source, $title, $tags, $evidence);
        }

        return $items + self::licensing() + self::panelAndSite() + self::decisions() + self::additional();
    }

    /** @return array<string, array<string, mixed>> */
    private static function licensing(): array
    {
        return [
            'L1' => self::item('§1.2', 'Anahtar üret / düzenle / sil', ['L1'], ['tests/Feature/Filament/Licensing/LicenseResourceTest.php']),
            'L2' => self::item('§1.2', 'Alan adına bağla, aktif/pasif yap', ['L2'], ['tests/Feature/Licensing/ActivationTest.php', 'tests/Feature/Licensing/VerdictMatrixTest.php']),
            'L3' => self::item('§1.2', 'Müşteri başına ücretli modüller ve modül talebi', ['L3'], ['tests/Feature/Licensing/EntitlementTest.php', 'tests/Feature/Licensing/ModuleRequestTest.php']),
            'L4' => self::item('§1.2', 'İmzalı güncelleme paketi yayınlama', ['L4'], ['tests/Feature/Licensing/Update/PackageDownloadTest.php', 'tests/Feature/Licensing/Release/ReleasePublisherTest.php']),
            'L5' => self::item('§1.2', 'RSA imzalı cevaplar, genel anahtar dağıtımı', ['L5'], ['tests/Contract/License/SignatureAndBindingTest.php', 'tests/Feature/Licensing/SigningKeysTest.php']),
            'L6' => self::item('§1.2', 'Beş API ucu', ['L6'], ['tests/Contract/License/ErrorCodesTest.php', 'tests/Feature/Licensing/ContractTest.php']),
            'L7' => self::item('§1.2', 'Kurulum izleme: son kontrol, sürüm, durum, hata', ['L7'], ['tests/Feature/Licensing/CallLogTest.php', 'tests/Feature/Monitoring/Engine/PassiveSignalTest.php']),
            'C13' => self::item('§1.3', 'ERP/CRM altyapısını yönetmeye tam uyum (HTTP sözleşmesi)', ['C13', 'L6'], ['tests/Contract/License/BackwardCompatibilityTest.php', 'tests/Feature/Licensing/Update/ErpContractFixtureTest.php']),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function panelAndSite(): array
    {
        return [
            'T2' => self::item('§2', 'Tam Tallstack, ERP ile aynı teknolojiler, yasaklar', ['T2', 'R10'], ['tests/Architecture/ForbiddenStackTest.php']),
            'T21' => self::item('§2.1', 'Kesin teknoloji tablosu (paketler ve dışlananlar)', ['T21'], ['composer.json']),
            'P31' => self::item('§3.1', 'Dashboard: ilk önizleme, gerçek veri', ['D1'], ['tests/Feature/Dashboard/Sources/CustomerAndLicenseMetricsTest.php', 'tests/Feature/Filament/Dashboard/DashboardWidgetsTest.php']),
            'P32' => self::item('§3.2', 'Müşteriler: üyelik bilgileri, 360 sekmeleri', ['CU'], ['tests/Feature/Resources/CustomerTest.php']),
            'P33' => self::item('§3.3', 'CMS: ana sayfa, sayfalar, blog (gelişmiş)', ['S1', 'S1b'], ['tests/Feature/Filament/Cms/CmsPanelWorkflowTest.php'], self::PASS, 'Sayfa, yazı, menü, SSS, form ve ana sayfa panelden düzenlenir; menü, plan/modül profili ve özellik grubu kaynakları vardır.'),
            'P34' => self::item('§3.4', 'Fiyatlarımız tablosu ve karşılaştırma sayfası', ['S2', 'S1b'], ['tests/Acceptance/SiteAcceptanceTest.php'], self::PARTIAL, 'Genel arayüz kaldırıldı (arayuz.md, W10); veri/mantık katmanı korunur, görünüm yeni design system ile yeniden kurulacak. Fiyat/karşılaştırma verisi ve panelden düzenleme sürer.'),
            'P35' => self::item('§3.5', 'ERP ve CRM için özel alan', ['S3'], ['tests/Acceptance/SiteAcceptanceTest.php'], self::PARTIAL, 'Genel arayüz kaldırıldı (arayuz.md, W10); veri/mantık katmanı korunur, görünüm yeni design system ile yeniden kurulacak.'),
            'P36' => self::item('§3.6', 'Lisans sunucusu takibi ve yapacakları', ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'], ['tests/Feature/Filament/Licensing/LicenseResourceTest.php']),
            'P37' => self::item('§3.7', 'Çok gelişmiş destek sistemi', ['SU1', 'SU2', 'SU3', 'SU4'], ['tests/Feature/Support/TicketLifecycleTest.php', 'tests/Feature/Support/SlaTest.php']),
            'P38' => self::item('§3.8', 'Monitoring: 5 durum, manuel+otomatik, anlık, profesyonel model', ['M1', 'M2', 'M3', 'M4'], ['tests/Feature/Monitoring/Engine/HealthEvaluatorTest.php', 'tests/Feature/Monitoring/Status/StatusPageTest.php']),
            'P39' => self::item('§3.9', 'Site ayarları', ['ST'], ['tests/Feature/Panel/SettingsTest.php']),
            'P310' => self::item('§3.10', 'Çoklu dil (tr, en, de, fr, nl) ve yeni dil altyapısı', ['S4', 'TR1'], ['tests/Feature/Lang/LangAddTest.php', 'tests/Architecture/LangParityTest.php']),
            'P311' => self::item('§3.11', 'SEO: JSON-LD, hreflang, sitemap, structured data', ['S4', 'S5', 'S6', 'S7'], ['tests/Feature/Site/Seo/StructuredDataTest.php', 'tests/Feature/Site/Seo/SitemapTest.php']),
            'P312' => self::item('§3.12', 'Filament + Sharp + Compact tema', ['TH'], ['tests/Feature/Panel/AppearanceTest.php']),
            'W4' => self::item('§4', 'Çalışma sırası (7 adım) teslim edildi', ['W4'], ['tests/Feature/Integration/NavigationIntegrityTest.php']),
            'W41' => self::item('§4.1', 'Önce eksiksiz admin paneli, sonra genel arayüz', ['W41'], ['tests/Feature/Auth/RolePermissionMatrixTest.php']),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function decisions(): array
    {
        return [
            'K50' => self::item('§5 proje klasörü', 'Proje klasörü kararı; ayrı git deposu alt sorusu', ['R1', 'D0'], ['.gitignore', '.gitattributes'], self::PARTIAL, 'Klasör kararı kapalı; ayrı git deposu kararı kullanıcıda (proje şu an depo değil).'),
            'K51' => self::item('§5 yetki modeli', 'Paketsiz rol modeli (5 rol, politika/Gate)', ['D1'], ['tests/Feature/Auth/RolePermissionMatrixTest.php']),
            'K52' => self::item('§5 ödeme', 'Ödeme sağlayıcısı ve fatura akışı (iyzico TRY, Stripe EUR/USD)', ['D2'], ['tests/Feature/Billing/Gateways', 'tests/Feature/Billing/OrderInvoiceLifecycleTest.php']),
            'K53' => self::item('§5 e-posta/SMS', 'E-posta sürücüsü (yedekli) ve SMS (NetGSM)', ['D3'], ['tests/Feature/Comms/MailFailoverTest.php', 'tests/Feature/Comms/Drivers']),
            'K54' => self::item('§5 B-10', 'Lisans projesi: Filament ile yeniden yazım', ['D4'], ['tests/Feature/Licensing/ArchitectureTest.php']),
            'K55' => self::item('§5 site sayfaları', 'Sayfa listesi, 5 dil kapsamı, site dil öneki', ['D5'], ['tests/Acceptance/SiteAcceptanceTest.php'], self::PARTIAL, 'Genel arayüz kaldırıldı (arayuz.md, W10); veri/mantık katmanı korunur, görünüm yeni design system ile yeniden kurulacak.'),
            'K56' => self::item('§5 monitoring', 'Araştırma, durum modeli, eşikler', ['D6'], ['tests/Feature/Monitoring/ThresholdsResolverTest.php']),
            'K57' => self::item('§5 destek', 'Destek kapsamı: kanallar, SLA, bilgi, ERP bağlantısı', ['D7'], ['tests/Feature/Support/SlaTest.php', 'tests/Feature/Support/Erp/ErpEndpointTest.php']),
            'K58' => self::item('§5 fiyat', 'Fiyatlandırma modeli', ['D8'], ['tests/Feature/Billing/PriceQuoterTest.php']),
            'K59' => self::item('§5 anahtar yönetimi', 'LICENSE_SERVER_URL ve RSA anahtar saklama/rotasyon', ['D9'], ['tests/Feature/Licensing/Update/KeyRotationTest.php', 'tests/Feature/Ops/Deploy']),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function additional(): array
    {
        return [
            'E1' => self::item('§10.1', 'SSR / hız: tam sayfa önbellek, ETag/304, sıkıştırma', ['S8'], ['tests/Acceptance/SiteAcceptanceTest.php'], self::PARTIAL, 'Genel arayüz kaldırıldı (arayuz.md, W10); veri/mantık katmanı korunur, görünüm yeni design system ile yeniden kurulacak. Tam sayfa önbelleği ve sıkıştırma yeni katmanla gelecek.'),
            'E2' => self::item('§10.2', 'Her içerikte kayda özel SEO alanları (5 dil)', ['S5', 'S5b'], ['tests/Feature/Site/Seo/ContentSourcesTest.php'], self::PASS, 'Sayfa, yazı, kategori, etiket, yazar ve plan/modül profili SEO bölümünü panelde taşır.'),
            'E3' => self::item('§10.3', 'GEO dosyaları panelden düzenlenir', ['S7'], ['tests/Feature/Seo/SeoPagesTest.php', 'tests/Feature/Seo/TextFileControllerTest.php']),
            'E4' => self::item('§10.4', 'JSON-LD / schema / structured data', ['S6'], ['tests/Feature/Site/Seo/StructuredDataTest.php']),
            'E5' => self::item('§10.5', 'PWA: panel ve site', ['PA', 'S10'], ['tests/Feature/Pwa/ManifestTest.php', 'tests/Feature/Site/Pwa/SiteManifestTest.php']),
            'E6' => self::item('§10.6', 'Temiz kod, temiz kaynak görünümü', ['C6'], ['tests/Architecture/NoEmojiTest.php', 'tests/Feature/Seo/SourceHygieneTest.php']),
            'E7' => self::item('§10.7', 'Gelişmiş arama + Ctrl/Cmd+K', ['K1', 'S9'], ['tests/Feature/Search/Panel/PanelSearchTest.php', 'tests/Feature/Site/Search/SearchEndpointsTest.php']),
            'E8' => self::item('§10.8', 'Klavye kısayolları + yardım penceresi (?)', ['K2'], ['tests/Feature/Panel/ShortcutsTest.php']),
            'E9' => self::item('§10.9', 'Gelişmiş filtre: çoklu koşul, tarih, kayıtlı filtre', ['F1'], ['tests/Feature/Resources/CustomerFilterTest.php']),
            'E10' => self::item('§10.10', 'Çeviri altyapısı: denetim, yönetim, fallback, hreflang', ['TR1', 'S4'], ['tests/Feature/Lang/TranslationManagerTest.php', 'tests/Feature/Lang/HreflangTest.php']),
            'E11' => self::item('§10.11', 'Marka bilgileri varsayılan olarak ayarlarda', ['B1'], ['tests/Feature/Settings/GeneralSettingsTest.php']),
        ];
    }

    /**
     * @param  list<string>  $tags
     * @param  list<string>  $evidence
     * @return array{source: string, title: string, tags: list<string>, evidence: list<string>, status: string, note: string}
     */
    private static function item(string $source, string $title, array $tags, array $evidence, string $status = self::PASS, string $note = ''): array
    {
        return ['source' => $source, 'title' => $title, 'tags' => $tags, 'evidence' => $evidence, 'status' => $status, 'note' => $note];
    }
}
