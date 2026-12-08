<?php

namespace Tests\Support\Site\Sections;

use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/** Test eşleyicisi: `rich_text` bloğunu `data.text` değeriyle basar. */
final class RichTextMapper implements SectionMapper
{
    public function key(): string
    {
        return 'rich_text';
    }

    public function render(array $data, SiteContext $context): Htmlable|string
    {
        return new HtmlString('<p class="rich">'.e((string) ($data['text'] ?? '')).'</p>');
    }
}
