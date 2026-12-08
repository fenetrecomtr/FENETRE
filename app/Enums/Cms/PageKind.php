<?php

namespace App\Enums\Cms;

/**
 * Sayfa türü. Sistem türleri anahtarlıdır (`cms_pages.key`): silinemez, anahtarı değişmez; içerik ve slug
 * dilden düzenlenir. Kod sayfaya slug ile değil anahtarla bağlanır (menü, sitemap, JSON-LD türü).
 */
enum PageKind: string
{
    case Home = 'home';
    case Pricing = 'pricing';
    case Compare = 'compare';
    case ProductErp = 'product_erp';
    case ProductCrm = 'product_crm';
    case ModulesIndex = 'modules_index';
    case BlogIndex = 'blog_index';
    case Contact = 'contact';
    case Faq = 'faq';
    case About = 'about';
    case Privacy = 'privacy';
    case Terms = 'terms';
    case Cookies = 'cookies';
    case Kvkk = 'kvkk';
    case Impressum = 'impressum';
    case Search = 'search';
    case NotFound = 'not_found';

    /** Ürün özellik sayfası: ebeveyni ürün merkezi olan serbest sayfa. */
    case Feature = 'feature';

    /**
     * Hizmet sayfası: kendi yönetim ekranı, menü grubu ve yayın akışı olan sayfa ağacı (çatı > alt çatı > alt sayfa).
     * Genel "Sayfalar" listesine girmez.
     */
    case Service = 'service';

    /** Serbest (sistem anahtarı olmayan) sayfa. */
    case Standard = 'page';

    /** Anahtarlı (silinemez) sistem türü mü? */
    public function isSystem(): bool
    {
        return ! in_array($this, [self::Feature, self::Service, self::Standard], true);
    }

    /** Yalnızca arama motorlarına kapalı, kullanıcıya hizmet eden türler (arama, 404). */
    public function isUtility(): bool
    {
        return in_array($this, [self::Search, self::NotFound], true);
    }

    /** @return list<self> Sistem anahtarı taşıyan türler. */
    public static function system(): array
    {
        return array_values(array_filter(self::cases(), fn (self $kind): bool => $kind->isSystem()));
    }

    /** Arayüz dilinde tür adı. */
    public function label(): string
    {
        return __('cms.page_kinds.'.$this->value);
    }
}
