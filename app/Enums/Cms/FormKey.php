<?php

namespace App\Enums\Cms;

/** Genel sitedeki form türleri. */
enum FormKey: string
{
    case Contact = 'contact';
    case DemoRequest = 'demo_request';

    public function label(): string
    {
        return __('cms.form_keys.'.$this->value);
    }
}
