<?php

namespace App\Site\Catalog\Data;

/**
 * Plan/modül profil sayfasının hesaplanmış görünümü: şablon verisi, Product yapısal veri düğümü ve SEO şablon değişkenleri.
 */
final readonly class ProfileView
{
    /**
     * @param  array<string, mixed>  $data  Şablon verisi (`site.catalog.pages.profile`).
     * @param  array<string, mixed>  $node  Product/Offer yapısal veri düğümü.
     * @param  array<string, string>  $seoVariables  SEO şablon değişkenleri (`plan_name`/`module_name`, `price`, `currency`, `tagline`).
     */
    public function __construct(
        public array $data,
        public array $node,
        public array $seoVariables,
    ) {}
}
