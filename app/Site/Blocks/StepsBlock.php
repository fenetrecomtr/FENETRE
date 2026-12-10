<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Rendering\SiteContext;

/** Numaralı adımlar; isteğe bağlı olarak HowTo yapısal verisi üretir. */
final class StepsBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-list-bullet';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::repeater('items', [BlockField::text('title', required: true, max: 120), BlockField::textarea('text', required: true, max: 500)], min: 2, max: 10),
            BlockField::toggle('as_how_to'),
        ];
    }

    /**
     * HowTo düğümü: yalnız `as_how_to` açıksa ve en az bir adım doluysa üretilir.
     *
     * @param  array<string, mixed>  $state
     * @return list<array<string, mixed>>
     */
    public function jsonLd(array $state, SiteContext $context): array
    {
        if (! ($state['as_how_to'] ?? false)) {
            return [];
        }

        $steps = [];

        foreach ((array) ($state['items'] ?? []) as $item) {
            $name = trim((string) ($item['title'] ?? ''));

            if ($name === '') {
                continue;
            }

            $steps[] = [
                '@type' => 'HowToStep',
                'name' => $name,
                'text' => trim((string) ($item['text'] ?? '')),
            ];
        }

        if ($steps === []) {
            return [];
        }

        return [[
            '@type' => 'HowTo',
            // Başlık boşsa bölümün görünen yedek başlığı (`StepsMapper`) kullanılır; ikisi aynı kalır.
            'name' => trim((string) ($state['title'] ?? '')) ?: (string) __('site_sections_marketing.steps_heading', [], $context->locale),
            'step' => $steps,
        ]];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home, BlockSet::Catalog];
    }
}
