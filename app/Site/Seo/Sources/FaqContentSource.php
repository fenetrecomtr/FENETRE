<?php

namespace App\Site\Seo\Sources;

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\Page;
use App\Site\Routing\SiteUrlGenerator;
use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\Geo\Sources\ContentSource;
use App\Support\Seo\SiteIdentity;
use App\Support\Seo\Text;

/** llms dosyalarının "SSS" bölümü: etkin gruplardaki, dilde sorusu olan etkin soru-cevap çiftleri. */
final class FaqContentSource implements ContentSource
{
    /** Özet satırındaki cevabın en çok uzunluğu (karakter). */
    private const SUMMARY_LENGTH = 200;

    public function __construct(private readonly SiteUrlGenerator $urls) {}

    public function key(): string
    {
        return 'faq';
    }

    public function label(string $locale): string
    {
        return __('site_search.llms.faq', [], $locale);
    }

    public function items(string $locale, SiteIdentity $site): iterable
    {
        $page = Page::query()->where('kind', PageKind::Faq->value)->first();
        $base = $page === null ? null : $this->urls->url($page, $locale);

        foreach (FaqGroup::query()->where('is_active', true)->with(['items' => fn ($items) => $items->where('is_active', true)])->orderBy('sort_order')->orderBy('id')->get() as $group) {
            foreach ($group->items as $item) {
                $question = Text::singleLine((string) $item->getTranslation('question', $locale, false));
                $answer = Text::singleLine(strip_tags((string) $item->getTranslation('answer', $locale, false)));

                if ($question === '' || $answer === '') {
                    continue;
                }

                yield new LlmsItem(
                    title: $question,
                    url: $base === null ? null : $base.'#faq-'.$group->key,
                    summary: mb_substr($answer, 0, self::SUMMARY_LENGTH),
                    markdown: $answer,
                    updatedAt: $item->updated_at,
                );
            }
        }
    }
}
