<?php

namespace App\Support\Seo\JsonLd\Builders;

use App\Support\Seo\SiteIdentity;

/**
 * Yerel işletme alanları: adres, koordinat, fiyat aralığı ve çalışma saatleri (GeneralSettings'ten).
 * Kuruluşla aynı `@id`'yi kullanır; grafik birleştirmesi iki düğümü tek düğüm yapar.
 */
final class LocalBusinessBuilder implements JsonLdBuilder
{
    private const DAY_NAMES = [
        'monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday',
        'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday',
    ];

    public function __construct(private readonly SiteIdentity $site) {}

    public function build(): ?array
    {
        $seo = $this->site->seo;
        $address = $seo->address;

        if (blank($address['street'] ?? null) && blank($address['city'] ?? null)) {
            return null;
        }

        return [
            '@type' => 'LocalBusiness',
            '@id' => $this->site->url('#organization'),
            'name' => $this->site->name(),
            'url' => $this->site->url('/'),
            'telephone' => $this->site->general->phone,
            'email' => $this->site->general->support_email,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $address['street'] ?? null,
                'postalCode' => $address['postal_code'] ?? null,
                'addressLocality' => $address['city'] ?? null,
                'addressRegion' => $address['region'] ?? null,
                'addressCountry' => $address['country'] ?? null,
            ],
            'geo' => filled($seo->geo['lat'] ?? null) && filled($seo->geo['lng'] ?? null) ? [
                '@type' => 'GeoCoordinates',
                'latitude' => $seo->geo['lat'],
                'longitude' => $seo->geo['lng'],
            ] : null,
            'priceRange' => $seo->price_range,
            'areaServed' => array_values(array_filter($seo->area_served)),
            'openingHoursSpecification' => $this->openingHours($this->site->general->working_hours),
        ];
    }

    /**
     * Aynı saatlere sahip günler tek belirtimde toplanır; kapalı günler atlanır.
     *
     * @param  array<int, array<string, mixed>>  $workingHours
     * @return list<array<string, mixed>>
     */
    private function openingHours(array $workingHours): array
    {
        $groups = [];

        foreach ($workingHours as $row) {
            if (empty($row['is_open']) || ! isset(self::DAY_NAMES[$row['day'] ?? ''])) {
                continue;
            }

            $groups[$row['opens_at'].'-'.$row['closes_at']][] = self::DAY_NAMES[$row['day']];
        }

        $specs = [];

        foreach ($groups as $range => $days) {
            [$opens, $closes] = explode('-', $range);
            $specs[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $days, 'opens' => $opens, 'closes' => $closes];
        }

        return $specs;
    }
}
