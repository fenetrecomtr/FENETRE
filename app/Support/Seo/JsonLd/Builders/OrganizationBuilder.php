<?php

namespace App\Support\Seo\JsonLd\Builders;

use App\Support\Seo\SiteIdentity;

/**
 * Kuruluş düğümü (`/#organization`): ad, logo, sosyal profiller ve iletişim noktası. Adres tanımlıysa düğüm
 * her sayfada ayrıca LocalBusiness olur (adres, telefon, e-posta, çalışma saatleri).
 */
final class OrganizationBuilder implements JsonLdBuilder
{
    public function __construct(private readonly SiteIdentity $site) {}

    public function build(): array
    {
        $seo = $this->site->seo;
        $general = $this->site->general;

        $node = [
            '@type' => $seo->organization_type,
            '@id' => $this->site->url('#organization'),
            'name' => $this->site->name(),
            'legalName' => $seo->organization_legal_name,
            'url' => $this->site->url('/'),
            'logo' => $seo->organization_logo ? [
                '@type' => 'ImageObject',
                '@id' => $this->site->url('#logo'),
                'url' => $this->site->url($seo->organization_logo),
            ] : null,
            'foundingDate' => $seo->founding_date,
            'sameAs' => array_values(array_filter($seo->same_as)),
            'contactPoint' => ($general->phone || $general->support_email) ? [[
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'telephone' => $general->phone,
                'email' => $general->support_email,
                'availableLanguage' => $this->site->locales(),
            ]] : null,
        ];

        $local = (new LocalBusinessBuilder($this->site))->build();

        if ($local === null) {
            return $node;
        }

        $local['@type'] = array_values(array_unique([$seo->organization_type, 'LocalBusiness']));

        return array_replace($node, array_filter($local, fn (mixed $value): bool => $value !== null));
    }
}
