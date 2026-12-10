<?php

namespace App\Site\Routing;

use App\Site\Exceptions\InvalidSlugException;
use App\Support\Lang\Locales;
use App\Support\Panel\PanelPath;
use Illuminate\Support\Str;

/**
 * Slug ve yol kuralları: küçük harf/rakam/tire, uzunluk sınırı ve ayrılmış ilk yol parçaları.
 * Panel, API ve teknik uçlarla (ve dil kodlarıyla) çakışan yol hiçbir içeriğe verilemez.
 */
final class SlugGuard
{
    private const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** Metinden, dilin harf kurallarına göre ASCII slug üretir ("Fiyatlandırma" -> "fiyatlandirma"). */
    public function slugify(string $text, string $locale): string
    {
        // Kesim bir tireye denk gelirse sonda bırakılmaz; aksi halde üretilen slug kendi kuralını (PATTERN) geçemez.
        return rtrim(Str::limit(Str::slug($text, '-', $locale), (int) config('site.max_slug_length'), ''), '-');
    }

    public function isValid(string $slug): bool
    {
        return $slug !== ''
            && mb_strlen($slug) <= (int) config('site.max_slug_length')
            && preg_match(self::PATTERN, $slug) === 1;
    }

    public function assertValid(string $slug): void
    {
        if (! $this->isValid($slug)) {
            throw new InvalidSlugException(__('cms.errors.slug_invalid', ['slug' => $slug]));
        }
    }

    /** İlk yol parçası ayrılmış mı (teknik uç ya da dil kodu)? */
    public function isReserved(string $segment): bool
    {
        return in_array(mb_strtolower($segment), $this->reservedSegments(), true);
    }

    /**
     * Yolun her parçası geçerli bir slug olmalı ve ilk parça ayrılmış olmamalı.
     * Dil kökü (boş yol) her zaman geçerlidir.
     */
    public function assertPathAllowed(string $path, bool $allowReserved = false): void
    {
        if ($path === '') {
            return;
        }

        $segments = explode('/', $path);

        foreach ($segments as $segment) {
            $this->assertValid($segment);
        }

        if (! $allowReserved && $this->isReserved($segments[0])) {
            throw new InvalidSlugException(__('cms.errors.slug_reserved', ['slug' => $segments[0]]));
        }
    }

    /**
     * Ayrılmış ilk parçalar: panel/site ayrılmış listesi (`PanelPath`; lisans öneki ve hesap slug'ları dahil) + dil kodları.
     *
     * @return list<string>
     */
    private function reservedSegments(): array
    {
        return [...PanelPath::reservedSegments(), ...Locales::codes()];
    }
}
