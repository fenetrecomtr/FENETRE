<?php

namespace App\Site\Seo\Markdown;

use App\Site\Blocks\HtmlText;

/** Bir SSS grubunun Markdown karşılığı: grup başlığı, giriş ve soru-cevap çiftleri. */
final class FaqMarkdown
{
    /** @param  list<array{question: string, answer: string}>  $items  Cevap temizlenmiş HTML'dir (`FaqCatalog`). */
    public static function group(string $title, string $intro, array $items): string
    {
        return MarkdownText::join([
            MarkdownText::heading(2, $title),
            $intro,
            ...array_map(fn (array $item): string => MarkdownText::join([MarkdownText::heading(3, $item['question']), HtmlText::markdown($item['answer'])]), $items),
        ]);
    }
}
