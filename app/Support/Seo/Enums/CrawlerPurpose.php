<?php

namespace App\Support\Seo\Enums;

/** Yapay zekâ tarayıcısının siteyi çekme amacı. */
enum CrawlerPurpose: string
{
    case Training = 'training';
    case Search = 'search';
    case UserAction = 'user_action';

    public function label(): string
    {
        return __('seo.crawlers.purposes.'.$this->value);
    }
}
