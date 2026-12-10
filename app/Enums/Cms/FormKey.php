<?php

namespace App\Enums\Cms;

/** Genel sitedeki form türleri. */
enum FormKey: string
{
    case Contact = 'contact';
    case DemoRequest = 'demo_request';

    public function label(?string $locale = null): string
    {
        return __('cms.form_keys.'.$this->value, [], $locale);
    }
}
