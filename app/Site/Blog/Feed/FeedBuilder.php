<?php

namespace App\Site\Blog\Feed;

use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\PostTranslation;
use App\Site\Blocks\BlockRegistry;
use App\Site\Blog\PostCard;
use App\Site\Blog\PostQuery;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SeoEpoch;
use App\Support\Seo\SiteIdentity;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Dil başına blog beslemesi (RSS 2.0; `atom:link rel=self`, `content:encoded`, `dc:creator`). Son yazılar yeniden eskiye
 * sıralanır; metin tam ya da özet olarak ayardan seçilir. Çıktı SEO sürüm sayacıyla anahtarlı önbelleğe yazılır:
 * yazı yayımlanınca ya da değişince besleme kendiliğinden yenilenir.
 */
final class FeedBuilder
{
    /** Beslemedeki en çok yazı sayısı. */
    private const ITEM_LIMIT = 30;

    private const CACHE_MINUTES = 15;

    public function __construct(
        private readonly PostQuery $posts,
        private readonly BlockRegistry $blocks,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteIdentity $identity,
        private readonly SiteSettings $settings,
    ) {}

    /** RSS gövdesi ve son değişiklik anı (`Last-Modified`/ETag için). */
    public function build(Page $index, string $locale): FeedDocument
    {
        /** @var array{xml: string, modified: int} $cached */
        $cached = Cache::remember(
            sprintf('site:feed:%d:%s:%d', SeoEpoch::current(), $locale, (int) $this->settings->feed_full_content),
            now()->addMinutes(self::CACHE_MINUTES),
            function () use ($index, $locale): array {
                $document = $this->render($index, $locale);

                return ['xml' => $document->xml, 'modified' => $document->lastModified->getTimestamp()];
            },
        );

        return new FeedDocument($cached['xml'], Date::createFromTimestamp($cached['modified']));
    }

    private function render(Page $index, string $locale): FeedDocument
    {
        $translation = $index->publishedTranslationFor($locale);

        if (! $translation instanceof PageTranslation) {
            throw new NotFoundHttpException;
        }

        $blogUrl = (string) $this->urls->url($index, $locale);
        $translations = $this->posts->published($locale)->limit(self::ITEM_LIMIT)->with('post')->get();
        $cards = [];

        foreach ($this->posts->cards($translations, $locale) as $card) {
            $cards[$card->postId] = $card;
        }

        $changed = $translations->map(fn (PostTranslation $item): ?CarbonInterface => $item->content_updated_at ?? $item->published_at)->filter()->max();

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $rss = $dom->createElement('rss');
        $rss->setAttribute('version', '2.0');
        $rss->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:atom', 'http://www.w3.org/2005/Atom');
        $rss->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:content', 'http://purl.org/rss/1.0/modules/content/');
        $rss->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:dc', 'http://purl.org/dc/elements/1.1/');
        $dom->appendChild($rss);

        $channel = $dom->createElement('channel');
        $rss->appendChild($channel);
        $this->text($dom, $channel, 'title', trim(($translation->title).' - '.$this->identity->name(), ' -'));
        $this->text($dom, $channel, 'link', $blogUrl);
        $this->text($dom, $channel, 'description', (string) ($translation->summary ?: $translation->title ?: $this->identity->name()));
        $this->text($dom, $channel, 'language', $locale);
        $this->text($dom, $channel, 'lastBuildDate', ($changed ?? now())->toRfc2822String());

        $self = $dom->createElementNS('http://www.w3.org/2005/Atom', 'atom:link');
        $self->setAttribute('href', rtrim($blogUrl, '/').'/feed.xml');
        $self->setAttribute('rel', 'self');
        $self->setAttribute('type', 'application/rss+xml');
        $channel->appendChild($self);

        foreach ($translations as $item) {
            $card = $cards[$item->post_id] ?? null;

            if ($card !== null) {
                $channel->appendChild($this->item($dom, $item, $card, $locale));
            }
        }

        return new FeedDocument((string) $dom->saveXML(), $changed ?? now());
    }

    private function item(DOMDocument $dom, PostTranslation $translation, PostCard $card, string $locale): DOMElement
    {
        $item = $dom->createElement('item');
        $url = $this->identity->url($card->path);

        $this->text($dom, $item, 'title', $translation->title);
        $this->text($dom, $item, 'link', $url);

        $guid = $dom->createElement('guid', htmlspecialchars($url, ENT_XML1));
        $guid->setAttribute('isPermaLink', 'true');
        $item->appendChild($guid);

        $this->text($dom, $item, 'pubDate', ($translation->published_at ?? $translation->created_at)->toRfc2822String());

        if ($card->authorName !== null) {
            $creator = $dom->createElementNS('http://purl.org/dc/elements/1.1/', 'dc:creator');
            $creator->appendChild($dom->createTextNode($this->clean($card->authorName)));
            $item->appendChild($creator);
        }

        if ($card->categoryName !== null) {
            $this->text($dom, $item, 'category', $card->categoryName);
        }

        $this->text($dom, $item, 'description', (string) $translation->excerpt);

        if ($this->settings->feed_full_content) {
            $content = $dom->createElementNS('http://purl.org/rss/1.0/modules/content/', 'content:encoded');
            $content->appendChild($dom->createTextNode($this->clean($this->fullContent($translation, $card->path, $locale))));
            $item->appendChild($content);
        }

        return $item;
    }

    /**
     * `content:encoded` gövdesi: blokların Markdown ikizi güvenli HTML'e çevrilir (okuyucular bu alanı HTML yorumlar).
     * Ham HTML girdisi atılır, güvensiz bağlantılar yazılmaz.
     */
    private function fullContent(PostTranslation $translation, string $path, string $locale): string
    {
        $markdown = $this->blocks->markdown((array) $translation->blocks, new SiteContext($locale, $path, $translation->post));

        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    private function text(DOMDocument $dom, DOMElement $parent, string $name, string $value): void
    {
        $element = $dom->createElement($name);
        $element->appendChild($dom->createTextNode($this->clean($value)));
        $parent->appendChild($element);
    }

    /** XML 1.0'da geçersiz denetim karakterlerini atar. */
    private function clean(string $value): string
    {
        return (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
    }
}
