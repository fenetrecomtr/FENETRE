<?php

namespace App\Site\Seo\Markdown;

use App\Models\Cms\Author;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\SiteRoute;
use App\Models\Cms\Tag;
use App\Site\Rendering\HandlerRegistry;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\PathNormalizer;
use App\Site\Routing\RouteOutcome;
use App\Site\Routing\RouteResolver;
use App\Site\Routing\SiteUrlGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Yayımlı bir sayfanın Markdown ikizi (GEO): HTML sayfasıyla aynı veriden ve aynı görünürlük penceresinden üretilen temiz
 * Markdown. Gövdeyi sayfanın işleyicisi verir (`ProvidesMarkdown`: liste, veri bölümü, iletişim kartı...); ek içeriği
 * olmayan sayfada başlık, özet ve blok akışı yeterlidir. Yalnız yol dizininde güncel olan, arama motorlarına açık sayfa,
 * yazı, katalog profili ve blog sınıflandırma sayfası için üretilir; taslak, arşiv, `noindex` ve yardımcı sayfalar
 * (arama, 404) ikiz vermez.
 */
final class MarkdownTwin
{
    public function __construct(
        private readonly RouteResolver $resolver,
        private readonly HandlerRegistry $handlers,
        private readonly TranslationMarkdown $translations,
        private readonly SiteUrlGenerator $urls,
    ) {}

    /**
     * @param  string  $path  Dil köküne göre yol (`.md` uzantısı olmadan); dil kökü boş dizgedir.
     */
    public function build(string $locale, string $path): ?MarkdownDocument
    {
        $path = PathNormalizer::normalize($path);
        $resolution = $this->resolver->resolve($locale, $path);

        if ($resolution->outcome !== RouteOutcome::Found) {
            return null;
        }

        $class = Relation::getMorphedModel((string) $resolution->routableType);
        $content = $class === null ? null : $class::query()->find($resolution->routableId);

        return $content === null ? null : $this->document($content, $locale, $path);
    }

    /** Yol dizinini elinde tutmayan çağıranlar (llms dosyaları) için: içeriğin bu dildeki güncel adresinin ikizi. */
    public function forContent(Model $content, string $locale): ?MarkdownDocument
    {
        $path = SiteRoute::query()
            ->where('routable_type', $content->getMorphClass())
            ->where('routable_id', $content->getKey())
            ->where('locale', $locale)
            ->where('is_current', true)
            ->value('path');

        return $path === null ? null : $this->document($content, $locale, (string) $path);
    }

    /**
     * İçeriğin bu dilde Markdown ikizi olabilir mi? Yardımcı sayfalar (arama, 404), arama motorlarına kapalı ve bu dilde
     * yayımda olmayan içerik ikiz vermez. HTML sayfa `<head>`'indeki ikiz bağlantısı da bu kurala bakar (ince liste ve
     * verisiz sayfa zaten `noindex` olduğundan bağlantı almaz).
     */
    public function eligible(Model $content, string $locale): bool
    {
        if (($content instanceof Page && ($content->kind->isUtility() || $content->noindex_default && $content->seoFor($locale) === null))) {
            return false;
        }

        return match (true) {
            $content instanceof Page, $content instanceof Post, $content instanceof CatalogProfile => $content->seoFor($locale)?->robots_index !== false
                && $content->publishedTranslationFor($locale) !== null,
            $content instanceof PostCategory, $content instanceof Author => $content->seoFor($locale)?->robots_index !== false
                && $content->is_active && ! $content->trashed(),
            $content instanceof Tag => $content->seoFor($locale)?->robots_index !== false,
            default => false,
        };
    }

    private function document(Model $content, string $locale, string $path): ?MarkdownDocument
    {
        if (! $this->eligible($content, $locale)) {
            return null;
        }

        $canonical = $this->urls->url($content, $locale);

        if ($canonical === null) {
            return null;
        }

        $kind = $content instanceof Page ? $content->kind->value : $content->getMorphClass();
        $context = new SiteContext($locale, $path, $content, $kind, [], false);
        $handler = $this->handlers->for($context);

        if ($handler instanceof ProvidesMarkdown) {
            $body = $handler->markdown($context);
        } else {
            $translation = $content instanceof Page || $content instanceof Post || $content instanceof CatalogProfile
                ? $content->publishedTranslationFor($locale)
                : null;
            $body = $translation instanceof ContentTranslation ? $this->translations->content($translation, $context) : null;
        }

        return $body === null ? null : new MarkdownDocument(body: $body->body(), canonical: $canonical, modified: $body->modified);
    }
}
