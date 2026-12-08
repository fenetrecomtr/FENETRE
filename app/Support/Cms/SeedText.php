<?php

namespace App\Support\Cms;

use App\Enums\Cms\PageKind;
use App\Settings\GeneralSettings;
use App\Site\Routing\SiteUrlPolicy;

/**
 * Tohum metinlerini `lang/{dil}/cms_seed*.php` dosyalarından okur. Marka adı ayardan gelir (kodda yazılı değildir);
 * HTML metinlerindeki `[[anahtar]]` işaretleri sistem sayfalarının o dildeki adresine çevrilir.
 */
final class SeedText
{
    /** Sistem sayfası bağlantı işaretleri: `[[pricing]]` -> `/{slug}/` (ana dil) ya da `/{dil}/{slug}/`. */
    private const LINK_PAGES = [
        'pricing' => PageKind::Pricing,
        'modules' => PageKind::ModulesIndex,
        'contact' => PageKind::Contact,
        'erp' => PageKind::ProductErp,
        'crm' => PageKind::ProductCrm,
        'blog' => PageKind::BlogIndex,
        'faq' => PageKind::Faq,
        'about' => PageKind::About,
    ];

    public function __construct(
        private readonly GeneralSettings $general,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /** Çeviri metni (`grup.anahtar`); marka adı `:brand` yer tutucusuna yazılır. */
    public function get(string $key, string $locale): string
    {
        return $this->links((string) trans($key, ['brand' => $this->general->brand_name], $locale), $locale);
    }

    /**
     * Bir çeviri dizisini olduğu gibi döndürür (liste ve iç içe diziler için).
     *
     * @return array<int|string, mixed>
     */
    public function group(string $key, string $locale): array
    {
        $value = trans($key, [], $locale);

        return is_array($value) ? $this->resolve($value, $locale) : [];
    }

    /** Sistem sayfasının o dildeki adresi. */
    public function link(PageKind $kind, string $locale): string
    {
        return $this->policy->path($locale, trans('site.system_slugs.'.$kind->value, [], $locale));
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<int|string, mixed>
     */
    private function resolve(array $values, string $locale): array
    {
        return array_map(
            fn (mixed $value): mixed => is_array($value) ? $this->resolve($value, $locale) : $this->links(str_replace(':brand', $this->general->brand_name, (string) $value), $locale),
            $values,
        );
    }

    private function links(string $text, string $locale): string
    {
        if (! str_contains($text, '[[')) {
            return $text;
        }

        foreach (self::LINK_PAGES as $token => $kind) {
            $text = str_replace('[['.$token.']]', $this->link($kind, $locale), $text);
        }

        return $text;
    }
}
