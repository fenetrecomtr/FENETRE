<?php

namespace App\Support\Seo\Geo;

use App\Settings\SeoSettings;
use App\Support\Seo\Data\AiCrawler;
use App\Support\Seo\Enums\CrawlerPurpose;
use App\Support\Seo\Enums\CrawlerRule;
use Illuminate\Support\Collection;

/** config/seo.php'deki tarayıcı listesini ve ayarlardaki kuralları birleştirir. */
final class AiCrawlerRegistry
{
    /** @return Collection<int, AiCrawler> */
    public function all(): Collection
    {
        return (new Collection(array_map(fn (array $row): AiCrawler => new AiCrawler(
            token: $row['token'],
            owner: $row['owner'],
            purpose: CrawlerPurpose::from($row['purpose']),
            docsUrl: $row['docs_url'],
            default: isset($row['default']) ? CrawlerRule::from($row['default']) : null,
        ), (array) config('seo.ai_crawlers', []))))->values();
    }

    /**
     * Tarayıcı için geçerli kural: ayardaki seçim; "varsayılana uy" ise kayıt defteri, o da yoksa genel ayar.
     * Dönen değer her zaman allow veya disallow'dur.
     */
    public function effectiveRule(AiCrawler $crawler, SeoSettings $settings): CrawlerRule
    {
        return $this->resolveRule($crawler->token, $crawler->default, $settings);
    }

    /** Özel (kayıt defterinde olmayan) belirteç için geçerli kural: kayıt defteri varsayılanı yoktur. */
    public function effectiveRuleForToken(string $token, SeoSettings $settings): CrawlerRule
    {
        return $this->resolveRule($token, null, $settings);
    }

    private function resolveRule(string $token, ?CrawlerRule $registryDefault, SeoSettings $settings): CrawlerRule
    {
        $chosen = CrawlerRule::tryFrom($settings->ai_crawlers[$token] ?? '') ?? CrawlerRule::Inherit;

        if ($chosen !== CrawlerRule::Inherit) {
            return $chosen;
        }

        return $registryDefault ?? CrawlerRule::tryFrom($settings->ai_crawler_default) ?? CrawlerRule::Allow;
    }

    /**
     * Ayarda kayıtlı olup kayıt defterinde bulunmayan serbest belirteçler (panelden eklenen özel tarayıcılar).
     *
     * @return Collection<int, string>
     */
    public function customTokens(SeoSettings $settings): Collection
    {
        $known = $this->all()->pluck('token');

        return collect(array_keys($settings->ai_crawlers))->reject(fn (string $token): bool => $known->contains($token))->values();
    }
}
