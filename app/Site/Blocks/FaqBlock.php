<?php

namespace App\Site\Blocks;

use App\Models\Cms\FaqGroup;
use App\Site\Rendering\Sections\Content\Support\FaqCatalog;
use App\Site\Rendering\SiteContext;
use App\Site\Seo\Markdown\FaqMarkdown;

/** Sık sorulan sorular: bir SSS grubunu gösterir ve FAQPage yapısal verisi üretir. */
final class FaqBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-question-mark-circle';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('intro', max: 600),
            BlockField::reference('group_id', 'cms_faq_groups,id', required: true),
            BlockField::toggle('only_featured'),
        ];
    }

    /**
     * FAQPage düğümü: bloktaki sorular ve düz metin cevapları.
     *
     * @param  array<string, mixed>  $state
     * @return list<array<string, mixed>>
     */
    public function jsonLd(array $state, SiteContext $context): array
    {
        $items = $this->items($state, $context->locale);

        if ($items === []) {
            return [];
        }

        return [[
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => HtmlText::plain($item['answer'])],
            ], $items),
        ]];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return list<array{question: string, answer: string}>
     */
    private function items(array $state, string $locale): array
    {
        $group = FaqGroup::query()->where('is_active', true)->find($state['group_id'] ?? 0);

        if ($group === null) {
            return [];
        }

        return $group->items()
            ->where('is_active', true)
            ->when($state['only_featured'] ?? false, fn ($query) => $query->where('is_featured', true))
            ->get()
            ->filter(fn ($item): bool => filled($item->getTranslation('question', $locale, false)))
            ->map(fn ($item): array => [
                'question' => $item->getTranslation('question', $locale, false),
                'answer' => (string) $item->getTranslation('answer', $locale, false),
            ])
            ->values()
            ->all();
    }

    /** SSS bölümüyle aynı grup ve maddeler (etkin, bu dilde sorusu olan). */
    public function markdown(array $state, SiteContext $context): string
    {
        $group = app(FaqCatalog::class)->group($state['group_id'] ?? null, $context, (bool) ($state['only_featured'] ?? false));

        if ($group === null) {
            return '';
        }

        return FaqMarkdown::group(trim((string) ($state['title'] ?? '')) ?: $group['name'], (string) ($state['intro'] ?? ''), $group['items']);
    }
}
