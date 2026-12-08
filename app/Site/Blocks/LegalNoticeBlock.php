<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Rendering\Sections\Content\Support\LegalEntityRows;
use App\Site\Rendering\SiteContext;
use App\Site\Seo\Markdown\MarkdownText;

/** Yasal künye: şirket kimliği bilgilerini ayarlardan doldurur (Impressum, aydınlatma metni iskeleti). */
final class LegalNoticeBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-scale';
    }

    protected function fields(): array
    {
        return [
            BlockField::select('variant', ['impressum', 'privacy', 'kvkk'], required: true),
            BlockField::textarea('intro', max: 800),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Legal];
    }

    /** Künye bölümüyle aynı satırlar (panel ayarları). */
    public function markdown(array $state, SiteContext $context): string
    {
        $rows = app(LegalEntityRows::class)->rows($context->locale);
        $intro = trim((string) ($state['intro'] ?? ''));

        if ($rows === [] && $intro === '') {
            return '';
        }

        $variant = (string) ($state['variant'] ?? '') ?: 'impressum';

        return MarkdownText::join([
            MarkdownText::heading(2, (string) __('site_sections_content.legal_notice.'.$variant, [], $context->locale)),
            $intro,
            MarkdownText::list(array_map(fn (array $row): string => $row['label'].': '.MarkdownText::link($row['value'], $row['href']), $rows)),
        ]);
    }
}
