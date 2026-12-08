<?php

namespace App\Support\Seo\Enums;

/** Bir tarayıcı için seçilebilen kural: varsayılana uy, izin ver, engelle. */
enum CrawlerRule: string
{
    case Inherit = 'inherit';
    case Allow = 'allow';
    case Disallow = 'disallow';

    public function label(): string
    {
        return __('seo.crawlers.rules.'.$this->value);
    }
}
