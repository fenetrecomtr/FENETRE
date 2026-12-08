<?php

namespace App\Site\Rendering\Handlers\Forms;

use App\Enums\Cms\FormKey;
use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Blocks\BlockWindow;
use App\Site\Forms\FormAssets;
use App\Site\Forms\FormPresenter;
use App\Site\Rendering\Handlers\PageHandler;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Seo\Markdown\ContactDetailsMarkdown;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use App\Site\Seo\Markdown\TranslationMarkdown;
use App\Support\Site\BrandContact;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * İletişim sayfası (`PageKind::Contact`): panelde yazılan blok akışına (iletişim formu bloğu dahil) ek olarak, ayarlardaki
 * iletişim bilgileri (telefon, WhatsApp, e-posta, adres, çalışma saatleri) kartını basar. Sayfada hiç `contact_form`
 * bloğu yoksa varsayılan iletişim formu eklenir; iletişim sayfası formsuz kalmaz.
 *
 * SEO, kanonik, hreflang ve yapısal veri (ContactPage) çekirdek `PageHandler` çıktısından aynen alınır; bu sınıf yalnız
 * şablonu ve ek görünüm verisini ekler. Harita ya da dış betik yoktur (adres için yalnız bağlantı verilir).
 */
final class ContactHandler implements ProvidesMarkdown, SiteHandler
{
    /** Genel sayfa işleyicisinin (öncelik 0) önüne geçen tür işleyici önceliği. */
    private const PRIORITY = 100;

    public function __construct(
        private readonly PageHandler $pages,
        private readonly BrandContact $brand,
        private readonly FormPresenter $presenter,
        private readonly FormAssets $assets,
        private readonly BlockWindow $window,
        private readonly TranslationMarkdown $translations,
        private readonly ContactDetailsMarkdown $details,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $context->subject instanceof Page && $context->subject->kind === PageKind::Contact;
    }

    public function priority(): int
    {
        return self::PRIORITY;
    }

    public function handle(SiteContext $context): SitePage
    {
        $page = $context->subject;

        if (! $page instanceof Page) {
            throw new NotFoundHttpException;
        }

        $base = $this->pages->handle($context);
        $translation = $context->preview ? $page->translationFor($context->locale) : $page->publishedTranslationFor($context->locale);

        if (! $translation instanceof PageTranslation) {
            throw new NotFoundHttpException;
        }

        return new SitePage(
            view: 'site.forms.contact',
            data: [
                ...$base->data,
                'assets' => $this->assets->tags($context),
                'contact' => $this->brand->forLocale($context->locale),
                'defaultForm' => $this->hasFormBlock($this->window->forContext($translation->blocks, $context)) ? null : $this->presenter->make(FormKey::Contact, $context->locale, $context->path),
            ],
            seo: $base->seo,
            schemaType: $base->schemaType,
            jsonLdNodes: $base->jsonLdNodes,
            breadcrumbs: $base->breadcrumbs,
            lastModified: $base->lastModified,
            alternates: $base->alternates,
            status: $base->status,
            cacheable: $base->cacheable,
        );
    }

    /** Blok akışı; iletişim formu bloğu bilgileri zaten veriyorsa kart ikinci kez yazılmaz. */
    public function markdown(SiteContext $context): ?MarkdownContent
    {
        $translation = $context->subject instanceof Page ? $context->subject->publishedTranslationFor($context->locale) : null;

        if (! $translation instanceof PageTranslation) {
            return null;
        }

        $content = $this->translations->content($translation, $context);

        return $this->hasFormBlock($this->window->forContext($translation->blocks, $context))
            ? $content
            : $content->with($this->details->for($context->locale));
    }

    /**
     * Çizilecek blok akışında çizilebilir bir iletişim formu bloğu var mı?
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    private function hasFormBlock(array $blocks): bool
    {
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'contact_form' && FormKey::tryFrom((string) ($block['data']['form_key'] ?? '')) !== null) {
                return true;
            }
        }

        return false;
    }
}
