<?php

namespace App\Site\Seo\Markdown;

use App\Models\Cms\ContentTranslation;
use App\Site\Blocks\BlockRegistry;
use App\Site\Rendering\SiteContext;

/** Dil satırı olan içeriğin (sayfa, yazı, profil) temel Markdown ikizi: başlık, özet ve blok akışı. */
final class TranslationMarkdown
{
    public function __construct(private readonly BlockRegistry $blocks) {}

    /** @param  array<int|string, mixed>|null  $blocks  İşleyicinin tamamladığı blok akışı; verilmezse dil satırınınki. */
    public function content(ContentTranslation $translation, SiteContext $context, ?array $blocks = null): MarkdownContent
    {
        return MarkdownContent::page(
            $translation->displayTitle(),
            (string) ($translation->getAttribute('summary') ?? $translation->getAttribute('excerpt') ?? ''),
            [$this->blocks->markdown($blocks ?? $translation->blocks ?? [], $context)],
            $translation->content_updated_at ?? $translation->getAttribute('updated_at'),
        );
    }
}
