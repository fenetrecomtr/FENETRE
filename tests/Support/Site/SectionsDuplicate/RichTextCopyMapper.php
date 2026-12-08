<?php

namespace Tests\Support\Site\SectionsDuplicate;

use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;

/** Test eşleyicisi: `rich_text` anahtarını ikinci kez bildirir (çakışma). */
final class RichTextCopyMapper implements SectionMapper
{
    public function key(): string
    {
        return 'rich_text';
    }

    public function render(array $data, SiteContext $context): Htmlable|string
    {
        return '';
    }
}
