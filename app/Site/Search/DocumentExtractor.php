<?php

namespace App\Site\Search;

use App\Enums\Cms\PageKind;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\FaqItem;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Site\Blocks\BlockRegistry;
use App\Site\Blocks\BlockWindow;
use App\Site\Blocks\HtmlText;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Search\Data\SearchDocumentData;
use App\Support\Seo\Text;
use Illuminate\Database\Eloquent\Model;

/**
 * Yayımlı içeriği dil başına düz metin arama belgesine çevirir. Belge YALNIZ genel sitede gerçekten yayımda olan
 * içerikten üretilir: taslak, arşiv, arama motorlarına kapatılmış (`noindex`) ve yardımcı (arama/404) sayfalar,
 * pasif plan/modül profilleri ve pasif SSS öğeleri null döner. Fiyat metni hiçbir belgeye girmez.
 */
final class DocumentExtractor
{
    /** SSS öğesinin kaynak takma adı (öğe çok biçimli harita dışındadır). */
    public const FAQ_SOURCE = 'cms_faq_item';

    /** Gövdeden başlık sayılan blok alanı. */
    private const HEADING_KEY = 'title';

    /** Özet alanının en çok uzunluğu (karakter); sütun 500 sınırındadır. */
    private const EXCERPT_LIMIT = 300;

    public function __construct(
        private readonly BlockRegistry $blocks,
        private readonly SiteUrlGenerator $urls,
        private readonly BlockWindow $window,
    ) {}

    /** Dizin satırının `source_type` değeri. */
    public function sourceType(Model $content): string
    {
        return $content instanceof FaqItem ? self::FAQ_SOURCE : $content->getMorphClass();
    }

    /** İçeriğin dildeki arama belgesi; dizine girmemesi gerekiyorsa null. */
    public function extract(Model $content, string $locale): ?SearchDocumentData
    {
        return match (true) {
            $content instanceof Page => $this->page($content, $locale),
            $content instanceof Post => $this->post($content, $locale),
            $content instanceof CatalogProfile => $this->profile($content, $locale),
            $content instanceof FaqItem => $this->faq($content, $locale),
            default => null,
        };
    }

    private function page(Page $page, string $locale): ?SearchDocumentData
    {
        $translation = $page->publishedTranslationFor($locale);

        if (! $translation instanceof PageTranslation || $page->kind->isUtility() || $this->isNoindex($page, $locale, $page->noindex_default)) {
            return null;
        }

        $path = $this->urls->path($page, $locale);

        if ($path === null) {
            return null;
        }

        return new SearchDocumentData(
            locale: $locale,
            docType: 'page',
            sourceType: $page->getMorphClass(),
            sourceId: (int) $page->getKey(),
            title: $translation->title,
            urlPath: $path,
            excerpt: $this->excerpt((string) $translation->summary, $translation->blocks),
            body: $this->body((string) $translation->summary, $translation->blocks),
            headings: $this->headings($translation->blocks),
            publishedAt: $translation->published_at,
            boost: $page->kind === PageKind::Home ? 5 : 0,
        );
    }

    private function post(Post $post, string $locale): ?SearchDocumentData
    {
        $translation = $post->publishedTranslationFor($locale);
        $path = $this->urls->path($post, $locale);

        if (! $translation instanceof PostTranslation || $path === null || $this->isNoindex($post, $locale, false)) {
            return null;
        }

        $labels = $post->loadMissing('tags')->tags->map(fn ($tag): string => (string) $tag->getTranslation('name', $locale, false));

        if ($post->loadMissing('category')->category !== null) {
            $labels->push((string) $post->category->getTranslation('name', $locale, false));
        }

        return new SearchDocumentData(
            locale: $locale,
            docType: 'post',
            sourceType: $post->getMorphClass(),
            sourceId: (int) $post->getKey(),
            title: $translation->title,
            urlPath: $path,
            excerpt: $this->excerpt((string) $translation->excerpt, $translation->blocks),
            body: $this->body((string) $translation->excerpt, $translation->blocks),
            headings: $this->headings($translation->blocks),
            tags: mb_substr($labels->filter()->unique()->implode(', '), 0, 255),
            publishedAt: $translation->published_at,
        );
    }

    private function profile(CatalogProfile $profile, string $locale): ?SearchDocumentData
    {
        $translation = $profile->publishedTranslationFor($locale);
        $path = $this->urls->path($profile, $locale);

        if (! $translation instanceof CatalogProfileTranslation || $path === null || $this->isNoindex($profile, $locale, false)) {
            return null;
        }

        /** @var list<array{title?: string, text?: string}> $features */
        $features = (array) $translation->getAttribute('features');
        $featureText = implode(' ', array_map(fn (array $feature): string => trim(($feature['title'] ?? '').' '.($feature['text'] ?? '')), $features));
        $lead = trim($translation->tagline.' '.$translation->summary);

        return new SearchDocumentData(
            locale: $locale,
            docType: 'catalog',
            sourceType: $profile->getMorphClass(),
            sourceId: (int) $profile->getKey(),
            title: $translation->headline,
            urlPath: $path,
            excerpt: $this->excerpt((string) ($translation->summary ?: $translation->tagline), $translation->blocks),
            body: $this->body($lead.' '.$featureText, $translation->blocks),
            headings: implode("\n", array_filter(array_column($features, 'title'))),
            publishedAt: $translation->published_at,
        );
    }

    private function faq(FaqItem $item, string $locale): ?SearchDocumentData
    {
        $question = trim((string) $item->getTranslation('question', $locale, false));
        $answer = Text::singleLine(HtmlText::plain((string) $item->getTranslation('answer', $locale, false)));
        $group = $item->loadMissing('group')->group;
        $page = Page::query()->where('kind', PageKind::Faq->value)->first();
        $path = $page === null ? null : $this->urls->path($page, $locale);

        if ($question === '' || $answer === '' || ! $item->is_active || $group === null || ! $group->is_active || $path === null) {
            return null;
        }

        return new SearchDocumentData(
            locale: $locale,
            docType: 'faq',
            sourceType: self::FAQ_SOURCE,
            sourceId: (int) $item->getKey(),
            title: $question,
            urlPath: $path.'#faq-'.$group->key,
            excerpt: mb_substr($answer, 0, self::EXCERPT_LIMIT),
            body: $answer,
            publishedAt: $item->updated_at,
        );
    }

    /** Yönetici içeriği arama motorlarına kapattıysa (SEO satırı ya da sayfa varsayılanı) belge üretilmez. */
    private function isNoindex(Page|Post|CatalogProfile $content, string $locale, bool $defaultNoindex): bool
    {
        $seo = $content->seoFor($locale);

        return $seo === null ? $defaultNoindex : ! $seo->robots_index;
    }

    /**
     * Özet yoksa gövdenin başından türetilen kısa özet.
     *
     * @param  array<int|string, mixed>  $blocks
     */
    private function excerpt(string $summary, array $blocks): string
    {
        $text = Text::singleLine(trim($summary) !== '' ? $summary : $this->blocks->searchText($blocks));

        return mb_substr($text, 0, self::EXCERPT_LIMIT);
    }

    /** @param  array<int|string, mixed>  $blocks */
    private function body(string $lead, array $blocks): string
    {
        return Text::singleLine(trim($lead.' '.$this->blocks->searchText($blocks)));
    }

    /**
     * Blok başlıkları (`title` alanları, iç içe öğeler dahil) ve zengin metindeki h2-h4 başlıkları.
     *
     * @param  array<int|string, mixed>  $blocks
     */
    private function headings(array $blocks): string
    {
        $found = [];
        $walk = function (mixed $node) use (&$walk, &$found): void {
            if (! is_array($node)) {
                return;
            }

            foreach ($node as $key => $value) {
                if ($key === self::HEADING_KEY && is_string($value) && trim($value) !== '') {
                    $found[] = Text::singleLine(strip_tags($value));
                } elseif (is_string($value) && preg_match_all('#<h[2-4][^>]*>(.*?)</h[2-4]>#isu', $value, $matches)) {
                    array_push($found, ...array_map(fn (string $heading): string => Text::singleLine(strip_tags($heading)), $matches[1]));
                } else {
                    $walk($value);
                }
            }
        };
        $walk($this->window->visible($blocks));

        return implode("\n", array_values(array_unique(array_filter($found))));
    }
}
