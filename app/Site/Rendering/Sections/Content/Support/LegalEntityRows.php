<?php

namespace App\Site\Rendering\Sections\Content\Support;

use App\Settings\GeneralSettings;
use App\Site\Settings\SiteSettings;
use App\Support\Site\BrandContact;

/**
 * Yasal künye satırları. Değerler yalnız panel ayarlarından gelir (şirket kimliği: `SiteSettings.legal_entity`;
 * adres, telefon, e-posta: `GeneralSettings`); tanımlı olmayan alan hiç satır üretmez. Sıra sabittir. Telefon, sitenin
 * diğer yüzeyleriyle aynı kaynaktan (`BrandContact`) okunur biçimde yazılır ve `tel:` bağlantısı E.164'tür.
 */
final class LegalEntityRows
{
    /** Satır anahtarı sırası: şirket kimliği, iletişim, sicil ve vergi bilgileri. */
    private const ORDER = [
        'company_name', 'representative', 'address', 'phone', 'email', 'kep_address',
        'registry_number', 'mersis_number', 'trade_registry_court', 'tax_office', 'tax_number',
    ];

    public function __construct(
        private readonly SiteSettings $site,
        private readonly GeneralSettings $general,
        private readonly BrandContact $contact,
    ) {}

    /**
     * @return list<array{key: string, label: string, value: string, href: string|null}>
     */
    public function rows(string $locale): array
    {
        $values = [
            ...(array) $this->site->legal_entity,
            'address' => $this->general->address,
            'phone' => $this->general->phone,
            'email' => $this->general->support_email,
        ];

        $rows = [];
        $phone = $this->contact->channels()['phone'];

        foreach (self::ORDER as $key) {
            $value = trim((string) ($values[$key] ?? ''));

            if ($value === '') {
                continue;
            }

            $formatted = $key === 'phone' ? $phone : null;

            $rows[] = [
                'key' => $key,
                'label' => __('site_sections_content.legal_entity.'.$key, [], $locale),
                'value' => $formatted['display'] ?? $value,
                'href' => $formatted['href'] ?? $this->href($key, $value),
            ];
        }

        return $rows;
    }

    /** E-posta ve telefon satırları tıklanabilir olur; diğerleri düz metindir. */
    private function href(string $key, string $value): ?string
    {
        return match ($key) {
            'email', 'kep_address' => filter_var($value, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$value : null,
            'phone' => preg_match('/^\+?[0-9\s().-]+$/', $value) === 1 ? 'tel:'.preg_replace('/[^\d+]/', '', $value) : null,
            default => null,
        };
    }
}
