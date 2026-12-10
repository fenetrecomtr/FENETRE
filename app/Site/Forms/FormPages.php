<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Blocks\BlockWindow;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Seo\Data\PageSeoInput;

/**
 * Bir içerik sayfasına bağlı olmayan iki form sayfasını kurar: teşekkür sayfası ve (gönderimin döneceği sayfa
 * çözülemediğinde) tek başına form sayfası. İkisi de dizinlenmez; başlık ve metinler dil dosyalarından, panelde
 * girilmişse sayfadaki `contact_form` bloğunun teşekkür alanlarından gelir.
 */
final class FormPages
{
    public function __construct(
        private readonly FormPresenter $presenter,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
        private readonly SiteLinks $links,
        private readonly FormAssets $assets,
        private readonly BlockWindow $window,
    ) {}

    /** Gönderim başarılı: "mesajınız alındı" sayfası. Herkese aynıdır, bu yüzden önbelleğe girebilir. */
    public function thanks(SiteContext $context, FormKey $form): SitePage
    {
        $locale = $context->locale;
        $content = $this->thanksContent($form, $locale);

        return new SitePage(
            view: 'site.forms.thanks',
            data: [
                'title' => $content['title'],
                'text' => $content['text'],
                'cta' => $content['cta'],
                'summary' => null,
            ],
            seo: $this->seo($context, $content['title'], $content['text']),
            alternates: $this->alternates('site.forms.thanks', $form),
        );
    }

    /** Form sayfası: gönderimin döneceği içerik sayfası bulunamadığında hatalı formu gösterir. Her zaman önbelleksizdir. */
    public function standalone(SiteContext $context, FormKey $form, int $status): SitePage
    {
        $title = __("site_forms.forms.{$form->value}.title", [], $context->locale);

        return new SitePage(
            view: 'site.forms.standalone',
            data: [
                'title' => $title,
                'summary' => null,
                'assets' => $this->assets->tags($context),
                'form' => $this->presenter->make($form, $context->locale, $context->path),
            ],
            seo: $this->seo($context, $title, null),
            status: $status,
            cacheable: false,
        );
    }

    /**
     * Teşekkür metni: panelde yazılmışsa sayfadaki `contact_form` bloğundan, yoksa dil dosyasından.
     * Blok alanları: `thanks_title`, `thanks_text`, `thanks_cta_label`, `thanks_cta_url`.
     *
     * @return array{title: string, text: string, cta: array{label: string, href: string}}
     */
    private function thanksContent(FormKey $form, string $locale): array
    {
        $block = $this->formBlock($form, $locale);
        $title = $this->blockText($block, 'thanks_title') ?? __("site_forms.forms.{$form->value}.thanks_title", [], $locale);
        $text = $this->blockText($block, 'thanks_text') ?? __("site_forms.forms.{$form->value}.thanks_text", [], $locale);
        $href = $this->links->href($this->blockText($block, 'thanks_cta_url'), $locale);
        $label = $this->blockText($block, 'thanks_cta_label');

        $cta = $href !== null && $label !== null
            ? ['label' => $label, 'href' => $href]
            : ['label' => __('site_forms.thanks.home', [], $locale), 'href' => $this->policy->path($locale)];

        return ['title' => $title, 'text' => $text, 'cta' => $cta];
    }

    /**
     * Dilde yayımda olan sayfalardaki, bu forma ait ve görünürlük penceresi açık ilk `contact_form` bloğunun verisi.
     *
     * @return array<string, mixed>
     */
    private function formBlock(FormKey $form, string $locale): array
    {
        $translations = PageTranslation::query()
            ->where('locale', $locale)
            ->published()
            ->whereLike('blocks', '%contact_form%')
            ->with('page')
            ->orderBy('id')
            ->get();

        foreach ($translations as $translation) {
            $page = $translation->page;

            if (! $page instanceof Page || $page->isUnavailable()) {
                continue;
            }

            foreach ($this->window->visible((array) $translation->blocks) as $block) {
                if (($block['type'] ?? null) === 'contact_form' && ($block['data']['form_key'] ?? null) === $form->value) {
                    return (array) $block['data'];
                }
            }
        }

        return [];
    }

    /** @param  array<string, mixed>  $data */
    private function blockText(array $data, string $field): ?string
    {
        $value = $data[$field] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /** Dizinlenmeyen, kendi adresi kanonik olan SEO girdisi. */
    private function seo(SiteContext $context, string $title, ?string $description): PageSeoInput
    {
        return new PageSeoInput(
            path: $this->policy->path($context->locale, $context->path),
            locale: $context->locale,
            title: $title,
            description: $description,
            noindex: true,
            nofollow: true,
        );
    }

    /**
     * Rotanın her dildeki yolu (dil değiştirici kaynağı).
     *
     * @return array<string, string>
     */
    private function alternates(string $route, FormKey $form): array
    {
        $paths = [];

        foreach (array_keys((array) config('locales.supported')) as $locale) {
            $paths[(string) $locale] = $this->urls->route($route, (string) $locale, ['form' => $form->value]);
        }

        return $paths;
    }
}
