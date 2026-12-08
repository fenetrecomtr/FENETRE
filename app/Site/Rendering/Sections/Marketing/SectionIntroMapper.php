<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/** `section_intro` bloğu: üst etiket, H2 başlık ve kısa metinden oluşan bölüm girişi (`ui.heading` tabanlı). */
final class SectionIntroMapper extends MarketingMapper
{
    public function key(): string
    {
        return 'section_intro';
    }

    protected function view(): string
    {
        return 'section-intro';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $title = $this->text($data, 'title');

        if ($title === '') {
            return null;
        }

        return [
            'title' => $title,
            'eyebrow' => $this->text($data, 'eyebrow'),
            'text' => $this->text($data, 'text'),
        ];
    }
}
