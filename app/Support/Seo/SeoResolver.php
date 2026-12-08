<?php

namespace App\Support\Seo;

use App\Site\Routing\SiteUrlPolicy;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\Data\ResolvedSeo;
use App\Support\Seo\Templates\TemplateRenderer;

/**
 * SEO çözüm zinciri: sayfa alanı -> tür şablonu -> sayfa varsayılanı -> site varsayılanı.
 * Çıktı görünüme hazır `ResolvedSeo`dur; tüm adresler mutlaktır.
 */
final class SeoResolver
{
    public function __construct(
        private readonly SiteIdentity $site,
        private readonly TemplateRenderer $templates,
        private readonly SiteUrlPolicy $policy,
    ) {}

    public function resolve(PageSeoInput $input): ResolvedSeo
    {
        $seo = $this->site->seo;
        $locale = $input->locale;
        $variables = $this->variables($input);

        $title = $this->pick($input->title, $this->template($input->type, 'title'), $input->variables['title'] ?? null, $variables, $locale)
            ?: $this->templates->render('%site_name%', $variables, $locale);
        $description = $this->pick($input->description, $this->template($input->type, 'description'), $input->variables['excerpt'] ?? null, $variables, $locale)
            ?: $this->site->localized($seo->default_description, $locale);
        $canonical = $this->canonical($input);
        $indexable = ! $input->noindex && ! $seo->noindex_site;
        $image = $input->image ?? $seo->default_og_image;
        $imageUrl = $image ? $this->site->url($image) : null;

        $ogTitle = $input->ogTitle ?: $title;
        $ogDescription = $input->ogDescription ?: $description;

        return new ResolvedSeo(
            locale: $locale,
            title: $title,
            description: $description,
            canonicalUrl: $canonical,
            robots: $this->robots($indexable, ! $input->nofollow, $input->robotsExtra),
            indexable: $indexable,
            og: [
                'type' => $input->ogType ?: 'website',
                'title' => $ogTitle,
                'description' => $ogDescription,
                'url' => $canonical,
                'siteName' => $this->site->name(),
                'locale' => $this->ogLocale($locale),
                'localeAlternates' => array_map(fn (string $other): string => $this->ogLocale($other), array_values(array_diff(array_keys($input->alternates), [$locale]))),
                'image' => $imageUrl ? ['url' => $imageUrl, 'width' => null, 'height' => null, 'alt' => $input->imageAlt] : null,
            ],
            twitter: [
                'card' => $input->twitterCard ?: ($imageUrl ? 'summary_large_image' : 'summary'),
                'title' => $input->twitterTitle ?: $ogTitle,
                'description' => $input->twitterDescription ?: $ogDescription,
                'image' => $imageUrl,
                'imageAlt' => $input->imageAlt,
                'site' => $seo->twitter_site,
                'creator' => $seo->twitter_creator,
            ],
            alternates: $this->alternates($input),
            breadcrumbs: $input->breadcrumbs,
            themeColor: $seo->theme_color,
            verification: array_filter([
                'google-site-verification' => $seo->google_site_verification,
                'msvalidate.01' => $seo->bing_site_verification,
                'yandex-verification' => $seo->yandex_verification,
                'p:domain_verify' => $seo->pinterest_verification,
            ]),
            focusKeyword: $input->focusKeyword,
        );
    }

    /**
     * Sayfa alanı doluysa onu, değilse şablonu, o da yoksa içerik varsayılanını kullanır.
     *
     * @param  array<string, string>  $variables
     */
    private function pick(?string $own, ?string $template, ?string $default, array $variables, string $locale): string
    {
        if (filled($own)) {
            return $this->templates->render($own, $variables, $locale);
        }

        if (filled($template)) {
            return $this->templates->render($template, $variables, $locale);
        }

        return filled($default) ? $this->templates->render($default, $variables, $locale) : '';
    }

    private function template(string $type, string $field): ?string
    {
        return $this->site->seo->title_templates[$type][$field] ?? null;
    }

    /** @return array<string, string> */
    private function variables(PageSeoInput $input): array
    {
        return [
            ...$input->variables,
            'page' => $input->page > 1 ? __('seo.page_number', ['number' => $input->page], $input->locale) : '',
        ];
    }

    /**
     * Kanonik adres: panelden elle girilen değer BİREBİR kullanılır. Yoksa sayfa yolu kanonik biçime (küçük harf, sonda `/`)
     * getirilir, sorgu ve parça atılır; sayfalı listelerde `?page=N` eklenir.
     */
    private function canonical(PageSeoInput $input): string
    {
        if (filled($input->canonicalUrl)) {
            return $this->site->url(trim((string) $input->canonicalUrl));
        }

        $path = explode('#', explode('?', $input->path, 2)[0], 2)[0];
        $url = $this->site->url($this->policy->canonicalPath($path));

        return $input->page > 1 ? $url.'?page='.$input->page : $url;
    }

    /**
     * @param  list<string>  $extra  Sayfaya özgü ek yönergeler (`noarchive`...); varsayılan yönergelerle birleşir.
     */
    private function robots(bool $index, bool $follow, array $extra = []): string
    {
        if (! $index) {
            return implode(',', ['noindex', $follow ? 'follow' : 'nofollow', ...$extra]);
        }

        // Varsayılan robots dizgesindeki index/follow bayrakları sayfa durumuna göre ayarlanır.
        $directives = array_values(array_filter(
            array_map('trim', explode(',', $this->site->seo->default_robots)),
            fn (string $directive): bool => ! in_array($directive, ['index', 'noindex', 'follow', 'nofollow'], true),
        ));

        return implode(',', array_unique(['index', $follow ? 'follow' : 'nofollow', ...$directives, ...$extra]));
    }

    /**
     * Yayımlı dil sürümleri + x-default (varsayılan dil sürümü).
     *
     * @return list<array{hreflang: string, href: string}>
     */
    private function alternates(PageSeoInput $input): array
    {
        $alternates = [];

        foreach ($input->alternates as $locale => $path) {
            $alternates[] = ['hreflang' => $locale, 'href' => $this->site->url($path)];
        }

        $default = $input->alternates[$this->site->defaultLocale()] ?? null;

        if ($default !== null && count($alternates) > 1) {
            $alternates[] = ['hreflang' => 'x-default', 'href' => $this->site->url($default)];
        }

        return $alternates;
    }

    /**
     * `tr` -> `tr_TR` biçimi (Open Graph). Bölge `config/locales.php` içindeki `regions` tablosundan gelir;
     * tabloda yoksa dil kodu büyük harfle tekrarlanır.
     */
    private function ogLocale(string $locale): string
    {
        return $locale.'_'.(config("locales.regions.{$locale}") ?? strtoupper($locale));
    }
}
