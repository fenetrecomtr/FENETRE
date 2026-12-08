<?php

namespace App\Enums\Cms;

/** Ekran görüntüsünün gösterildiği ürün alanı. */
enum ScreenshotArea: string
{
    case Erp = 'erp';
    case Crm = 'crm';
    case Module = 'module';
    case General = 'general';

    public function label(): string
    {
        return __('cms.screenshot_areas.'.$this->value);
    }
}
