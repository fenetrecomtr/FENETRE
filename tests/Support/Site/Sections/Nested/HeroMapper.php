<?php

namespace Tests\Support\Site\Sections\Nested;

use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;

/** Test eşleyicisi (alt klasörde): `hero` bloğu; boş çıktı üretir ve sarmalayıcı basılmamalıdır. */
final class HeroMapper implements SectionMapper
{
    public function key(): string
    {
        return 'hero';
    }

    public function render(array $data, SiteContext $context): Htmlable|string
    {
        return ($data['text'] ?? '') === '' ? '' : '<h1 class="hero">'.e((string) $data['text']).'</h1>';
    }
}
