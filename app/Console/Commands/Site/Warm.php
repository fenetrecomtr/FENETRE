<?php

namespace App\Console\Commands\Site;

use App\Site\Rendering\Cache\PageCache;
use App\Site\Seo\Sitemap\SitemapBuilder;
use App\Site\Seo\Sitemap\SitemapSource;
use App\Support\Seo\SiteIdentity;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

/**
 * `site:warm`: sitemap'teki her adresi (yani yayımda ve dizinlenebilir her sayfayı) gerçek istek hattından geçirip sunucu
 * tarafı sayfa önbelleğini doldurur. Yeni sürüm yayınlandıktan sonra ilk ziyaretçi soğuk sayfa görmesin diye dağıtımda çalışır.
 * Adresler site haritası kaynağından gelir; böylece ısıtılan küme, arama motorlarına bildirilen kümeyle birebir aynıdır.
 */
class Warm extends Command
{
    protected $signature = 'site:warm {--locale= : Yalnız bu dilin sayfalarını ısıt} {--fresh : Önce sayfa önbelleğini boşalt}';

    protected $description = 'Site haritasındaki sayfaları önbelleğe alır (sayfa önbelleğini ısıtır)';

    public function handle(SitemapBuilder $sitemap, SiteIdentity $identity, PageCache $cache, Kernel $kernel): int
    {
        if (! $cache->enabled()) {
            $this->components->warn(__('site.commands.warm_disabled'));

            return self::SUCCESS;
        }

        $requested = (string) $this->option('locale');

        if ($requested !== '' && ! in_array($requested, $identity->locales(), true)) {
            $this->components->error(__('site.commands.warm_invalid_locale', ['locale' => $requested]));

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $cache->flush();
        }

        // Önbellek anahtarı kaynağı (şema + sunucu adı + varsa port) taşır: ısıtma isteği ziyaretçininkiyle aynı olmalıdır.
        $base = $identity->baseUrl();
        $port = parse_url($base, PHP_URL_PORT);
        $host = parse_url($base, PHP_URL_HOST).($port === null ? '' : ':'.$port);
        $secure = str_starts_with($base, 'https://');
        $locales = $requested !== '' ? [$requested] : $identity->locales();
        [$warmed, $failed] = [0, 0];

        // İstek hattı dili sayfanın diline çevirir; komutun kendi çıktısı operatörün dilinde kalır.
        $operatorLocale = app()->getLocale();

        foreach ($locales as $locale) {
            foreach (SitemapSource::cases() as $source) {
                foreach ($sitemap->entries($locale, $source) as $entry) {
                    $request = Request::create((string) parse_url($entry->loc, PHP_URL_PATH), 'GET', server: ['HTTP_HOST' => $host, 'HTTPS' => $secure ? 'on' : 'off']);
                    $kernel->handle($request)->getStatusCode() === 200 ? $warmed++ : $failed++;
                }
            }
        }

        app()->setLocale($operatorLocale);

        $this->components->info(__('site.commands.warmed', ['warmed' => $warmed, 'failed' => $failed]));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
