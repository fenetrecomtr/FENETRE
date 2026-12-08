<?php

namespace App\Enums\Cms;

/** Sitedeki menü konumları; satırlar tohumlanır, panelden yalnız içerikleri düzenlenir. */
enum MenuKey: string
{
    case Header = 'header';
    case FooterProduct = 'footer_product';
    case FooterCompany = 'footer_company';
    case FooterLegal = 'footer_legal';
    case MobileExtra = 'mobile_extra';

    public function label(): string
    {
        return __('cms.menu_keys.'.$this->value);
    }
}
