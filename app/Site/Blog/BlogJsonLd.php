<?php

namespace App\Site\Blog;

use App\Models\Cms\Author;
use App\Models\Cms\PostTranslation;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\JsonLd\Builders\ArticleBuilder;
use App\Support\Seo\SiteIdentity;

/**
 * Blog sayfalarının yapısal veri düğümleri: yazı (BlogPosting), yazar (Person) ve liste (ItemList). Düğümler sayfanın
 * `@graph`ına `SiteJsonLdFactory` üzerinden eklenir; `@id`ler sayfanın kanonik adresine bağlıdır, böylece sayfa düğümüyle
 * (`#webpage`) ve kuruluşla bağlanırlar. Değerlerin tamamı panel/CMS verisidir; boş alanlar grafikten temizlenir.
 */
final class BlogJsonLd
{
    public function __construct(
        private readonly SiteIdentity $identity,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /**
     * Sayfanın kanonik mutlak adresi (`SeoResolver` ile aynı kural): panelde elle girilen adres BİREBİR, yoksa kanonik yol.
     * Düğüm `@id`leri bununla kurulur; sayfa düğümünün `@id`siyle aynı olmalıdır.
     */
    public function pageUrl(PageSeoInput $input): string
    {
        if (filled($input->canonicalUrl)) {
            return $this->identity->url(trim((string) $input->canonicalUrl));
        }

        $path = explode('#', explode('?', $input->path, 2)[0], 2)[0];
        $url = $this->identity->url($this->policy->canonicalPath($path));

        return $input->page > 1 ? $url.'?page='.$input->page : $url;
    }

    /**
     * @param  list<array{url: string, name: string}>  $items
     * @return array<string, mixed>|null
     */
    public function itemList(string $pageUrl, array $items): ?array
    {
        if ($items === []) {
            return null;
        }

        return [
            '@type' => 'ItemList',
            '@id' => $pageUrl.'#itemlist',
            'itemListElement' => array_map(
                fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'url' => $item['url'], 'name' => $item['name']],
                $items,
                array_keys($items),
            ),
        ];
    }

    /**
     * @param  array{name: string, url?: string}|null  $author  Yazarsız yazıda `SiteJsonLdFactory` yayıncı kuruluşu yazar yapar.
     * @param  list<string>  $tags
     * @return array<string, mixed>
     */
    public function article(string $pageUrl, PostTranslation $translation, string $locale, ?string $image, ?array $author, ?string $section, array $tags): array
    {
        $published = $translation->published_at ?? $translation->created_at;
        $modified = $translation->content_updated_at ?? $translation->updated_at ?? $published;

        $node = (new ArticleBuilder(
            site: $this->identity,
            pageUrl: $pageUrl,
            headline: $translation->title,
            datePublished: $published->toIso8601String(),
            dateModified: $modified->toIso8601String(),
            images: $image === null ? [] : [$this->identity->url($image)],
            author: $author,
            type: 'BlogPosting',
            section: $section,
            wordCount: $this->wordCount((string) $translation->search_text),
        ))->build();

        return [
            ...$node,
            'url' => $pageUrl,
            'description' => $translation->excerpt,
            'inLanguage' => $locale,
            'keywords' => $tags === [] ? null : implode(', ', $tags),
        ];
    }

    /**
     * @param  string|null  $description  Yazar sayfasında gösterilen tanıtım metni.
     * @return array<string, mixed>
     */
    public function person(Author $author, string $locale, string $pageUrl, ?string $description): array
    {
        return [
            '@type' => 'Person',
            '@id' => $pageUrl.'#person',
            'name' => $author->name,
            'url' => $pageUrl,
            'jobTitle' => $author->getTranslation('job_title', $locale, false),
            'description' => $description,
            'sameAs' => $this->profiles($author),
            'worksFor' => ['@id' => $this->identity->url('#organization')],
            'mainEntityOfPage' => ['@id' => $pageUrl.'#webpage'],
        ];
    }

    /**
     * Yazarın harici profil adresleri: yalnız `http(s)`.
     *
     * @return list<string>
     */
    private function profiles(Author $author): array
    {
        $profiles = [];

        foreach ((array) $author->same_as as $url) {
            if (preg_match('#^https?://#i', (string) $url) === 1) {
                $profiles[] = (string) $url;
            }
        }

        return $profiles;
    }

    private function wordCount(string $text): ?int
    {
        $count = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return $count > 0 ? $count : null;
    }
}
