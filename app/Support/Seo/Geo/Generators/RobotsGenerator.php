<?php

namespace App\Support\Seo\Geo\Generators;

use App\Support\Panel\PanelPath;
use App\Support\Seo\Data\TextFileContext;
use App\Support\Seo\Enums\CrawlerRule;
use App\Support\Seo\Geo\AiCrawlerRegistry;
use Illuminate\Support\Facades\Route;

/**
 * robots.txt gövdesi: genel kurallar, yapay zekâ tarayıcı grupları ve Sitemap satırları.
 * Çıktı deterministiktir; aynı kurala sahip tarayıcılar tek grupta birleştirilir.
 */
final class RobotsGenerator implements TextFileGenerator
{
    public function __construct(private readonly AiCrawlerRegistry $crawlers) {}

    public function generate(TextFileContext $context): string
    {
        $seo = $context->site->seo;
        $blocks = [];

        if ($seo->noindex_site) {
            // Hazırlık/staging anahtarı: tüm site kapalı, ayrıca tarayıcı grupları gereksiz.
            $blocks[] = "User-agent: *\nDisallow: /";
        } else {
            $blocks[] = $this->group(['*'], $this->generalRules());

            foreach ($this->crawlerGroups($context) as $block) {
                $blocks[] = $block;
            }
        }

        $sitemaps = $this->sitemaps($context);

        if ($sitemaps !== []) {
            $blocks[] = implode("\n", array_map(fn (string $url): string => 'Sitemap: '.$url, $sitemaps));
        }

        return implode("\n\n", $blocks);
    }

    /** @return list<string> */
    private function generalRules(): array
    {
        return [...$this->disallowRules(), 'Allow: /'];
    }

    /** @return list<string> */
    private function disallowRules(): array
    {
        // Yalnız varsayılan panel yolu yazılır: özel adres herkese açık dosyada ilan edilmez (dizinlemeyi
        // panel yanıtlarındaki `X-Robots-Tag` başlığı engeller).
        $panel = PanelPath::isDefault() ? [PanelPath::relative()] : [];
        $paths = array_unique([...$panel, ...config('seo.disallowed_paths')]);

        return array_map(fn (string $path): string => 'Disallow: '.$path, array_values($paths));
    }

    /** @return list<string> */
    private function crawlerGroups(TextFileContext $context): array
    {
        $seo = $context->site->seo;
        $byRule = [CrawlerRule::Allow->value => [], CrawlerRule::Disallow->value => []];

        foreach ($this->crawlers->all() as $crawler) {
            $byRule[$this->crawlers->effectiveRule($crawler, $seo)->value][] = $crawler->token;
        }

        foreach ($this->crawlers->customTokens($seo) as $token) {
            $rule = CrawlerRule::tryFrom($seo->ai_crawlers[$token]) ?? CrawlerRule::Inherit;
            $byRule[($rule === CrawlerRule::Inherit ? CrawlerRule::tryFrom($seo->ai_crawler_default) ?? CrawlerRule::Allow : $rule)->value][] = $token;
        }

        $groups = [];

        if ($byRule['allow'] !== []) {
            $groups[] = $this->group($byRule['allow'], $this->generalRules());
        }

        if ($byRule['disallow'] !== []) {
            $groups[] = $this->group($byRule['disallow'], ['Disallow: /']);
        }

        return $groups;
    }

    /**
     * @param  list<string>  $agents
     * @param  list<string>  $rules
     */
    private function group(array $agents, array $rules): string
    {
        return implode("\n", [...array_map(fn (string $agent): string => 'User-agent: '.$agent, $agents), ...$rules]);
    }

    /** @return list<string> */
    private function sitemaps(TextFileContext $context): array
    {
        $site = $context->site;

        // Site haritası rotası yokken kendi adresimiz yazılmaz (404 Sitemap satırı arama konsolunda hata üretir).
        $own = Route::has((string) config('seo.sitemap_route')) ? [$site->url('sitemap.xml')] : [];

        return collect([...$own, ...$site->seo->robots_extra_sitemaps])
            ->map(fn (string $url): string => trim($url))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
