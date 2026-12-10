<?php

namespace App\Support\Seo\Geo\Generators;

use App\Models\SeoTextFile;
use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\Data\TextFileContext;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Geo\Sources\ContentSourceRegistry;
use App\Support\Seo\Text;

/**
 * llms.txt (llmstxt.org biçimi): H1 site adı, blockquote özet, bölümler altında bağlantı listeleri.
 * Kök dosya, diğer dil varyantlarına "Languages" bölümüyle bağlanır.
 */
final class LlmsGenerator implements TextFileGenerator
{
    public function __construct(private readonly ContentSourceRegistry $sources) {}

    public function generate(TextFileContext $context): string
    {
        $site = $context->site;
        $locale = $context->locale();
        $lines = ['# '.Text::singleLine($site->name())];

        $summary = $site->localized($site->seo->llms_summary, $locale);

        if ($summary !== '') {
            $lines[] = '';
            $lines[] = '> '.Text::singleLine($summary);
        }

        foreach ($this->sources->ordered(array_values(array_filter($site->seo->llms_include_sections, is_string(...)))) as $source) {
            // Genel sayfası olmayan öğeler llms.txt'de bağlantısız kalacağından listeye alınmaz.
            $items = collect($source->items($locale, $site))
                ->filter(fn (LlmsItem $item): bool => filled($item->url))
                ->map(fn (LlmsItem $item): string => $this->bullet($item));

            if ($items->isNotEmpty()) {
                $lines[] = '';
                $lines[] = '## '.Text::singleLine($source->label($locale));
                array_push($lines, ...$items->all());
            }
        }

        array_push($lines, ...$this->languageLinks($context));

        return implode("\n", $lines);
    }

    private function bullet(LlmsItem $item): string
    {
        $note = Text::singleLine($item->summary);

        return '- ['.Text::singleLine($item->title).']('.Text::singleLine($item->markdownUrl ?? (string) $item->url).')'.($note !== '' ? ': '.$note : '');
    }

    /** @return list<string> */
    private function languageLinks(TextFileContext $context): array
    {
        if ($context->file->locale !== null) {
            return [];
        }

        $variants = SeoTextFile::query()
            ->where('key', TextFileKey::Llms->value)
            ->where('is_enabled', true)
            ->whereNotNull('locale')
            ->orderBy('locale')
            ->get();

        if ($variants->isEmpty()) {
            return [];
        }

        $lines = ['', '## Languages'];

        foreach ($variants as $variant) {
            $lines[] = '- ['.Text::singleLine(config('locales.supported')[$variant->locale] ?? $variant->locale).']('.$context->site->url($variant->path).')';
        }

        return $lines;
    }
}
