<?php

namespace App\Support\Seo\Geo\Generators;

use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\Data\TextFileContext;
use App\Support\Seo\Geo\Sources\ContentSourceRegistry;
use App\Support\Seo\Text;

/**
 * llms-full.txt: llms.txt ile aynı bölüm sırası; her öğenin tam Markdown gövdesi tek dosyada.
 * Boyut `seo.llms_full_max_bytes` sınırını aşarsa öğeler sırayla kırpılır ve sona bir not eklenir.
 */
final class LlmsFullGenerator implements TextFileGenerator
{
    public function __construct(private readonly ContentSourceRegistry $sources) {}

    public function generate(TextFileContext $context): string
    {
        $site = $context->site;
        $locale = $context->locale();
        $limit = (int) config('seo.llms_full_max_bytes');
        $output = '# '.Text::singleLine($site->name());

        $summary = $site->localized($site->seo->llms_summary, $locale);

        if ($summary !== '') {
            $output .= "\n\n> ".Text::singleLine($summary);
        }

        foreach ($this->sources->ordered(array_values(array_filter($site->seo->llms_include_sections, is_string(...)))) as $source) {
            foreach ($source->items($locale, $site) as $item) {
                $chunk = $this->section($source->label($locale), $item);

                if (strlen($output) + strlen($chunk) > $limit) {
                    return $output."\n\n<!-- ".__('seo.llms.truncated', [], $locale).' -->';
                }

                $output .= $chunk;
            }
        }

        return $output;
    }

    private function section(string $sourceLabel, LlmsItem $item): string
    {
        return "\n\n## ".Text::singleLine($item->title)."\n"
            .($item->url !== null ? 'Source: '.Text::singleLine($item->url)."\n" : '')
            .'Section: '.Text::singleLine($sourceLabel)
            .($item->markdown !== '' ? "\n\n".$item->markdown : '');
    }
}
