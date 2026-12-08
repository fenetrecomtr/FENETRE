<?php

namespace App\Enums\Cms;

/** Blok kümesi: hangi içerik türünde hangi blokların kullanılabileceğini belirler. */
enum BlockSet: string
{
    case Page = 'page';
    case Home = 'home';
    case Post = 'post';
    case Catalog = 'catalog';
    case Legal = 'legal';
    case Pricing = 'pricing';
    case Compare = 'compare';
    case Contact = 'contact';

    public function label(): string
    {
        return __('cms.block_sets.'.$this->value);
    }

    /** Sayfa türüne uygun blok kümesi. */
    public static function forPageKind(PageKind $kind): self
    {
        return match ($kind) {
            PageKind::Home => self::Home,
            PageKind::Pricing => self::Pricing,
            PageKind::Compare => self::Compare,
            PageKind::Contact => self::Contact,
            PageKind::Privacy, PageKind::Terms, PageKind::Cookies, PageKind::Kvkk, PageKind::Impressum => self::Legal,
            default => self::Page,
        };
    }
}
