<?php

namespace App\Site\Blocks;

use App\Site\Rendering\Sections\Content\Support\FaqCatalog;
use App\Site\Rendering\Sections\Content\Support\FaqSchema;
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
            BlockField::text('action_label', max: 60),
            BlockField::url('action_url'),
            BlockField::reference('group_id', 'cms_faq_groups,id', required: true),
            BlockField::toggle('only_featured'),
        ];
    }

    /**
     * FAQPage düğümü: görünür bölümle aynı maddeler (`FaqCatalog`), düz metin cevaplarla (`FaqSchema`).
     *
     * @param  array<string, mixed>  $state
     * @return list<array<string, mixed>>
     */
    public function jsonLd(array $state, SiteContext $context): array
    {
        $group = app(FaqCatalog::class)->group($state['group_id'] ?? null, $context, (bool) ($state['only_featured'] ?? false));
        $node = $group === null ? null : app(FaqSchema::class)->node($group['items']);

        return $node === null ? [] : [$node];
    }

    /** SSS bölümüyle aynı grup ve maddeler (etkin, bu dilde sorusu ve cevabı olan). */
    public function markdown(array $state, SiteContext $context): string
    {
        $group = app(FaqCatalog::class)->group($state['group_id'] ?? null, $context, (bool) ($state['only_featured'] ?? false));

        if ($group === null) {
            return '';
        }

        return FaqMarkdown::group(trim((string) ($state['title'] ?? '')) ?: $group['name'], (string) ($state['intro'] ?? ''), $group['items']);
    }
}
