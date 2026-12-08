<?php

namespace App\Enums\Cms;

/** Menü öğesinin hedef türü. */
enum MenuItemType: string
{
    case Page = 'page';
    case CatalogProfile = 'catalog_profile';
    case Route = 'route';
    case Url = 'url';
    case Label = 'label';

    public function label(): string
    {
        return __('cms.menu_item_types.'.$this->value);
    }
}
