<?php

namespace App\Support\Seo\Enums;

/** Panelden yönetilen GEO/arama motoru metin dosyası türleri. */
enum TextFileKey: string
{
    case Robots = 'robots';
    case Llms = 'llms';
    case LlmsFull = 'llms_full';
    case Humans = 'humans';
    case Security = 'security';
    case Ads = 'ads';
    case AppAds = 'app_ads';
    case Custom = 'custom';

    /** Sabit dosyalar silinemez, yalnızca devre dışı bırakılır. */
    public function isFixed(): bool
    {
        return $this !== self::Custom;
    }

    /**
     * Sabotaja açık dosyalar: arama motoru erişimi (robots), güvenlik iletişimi (security) ve
     * reklam yetkilendirmesi (ads, app-ads). Değiştirmek kritik izin ister.
     */
    public function isCritical(): bool
    {
        return in_array($this, [self::Robots, self::Security, self::Ads, self::AppAds], true);
    }

    /** Dil varyantı (llms/{dil}.txt) üretilebilen türler. */
    public function supportsLocaleVariants(): bool
    {
        return in_array($this, [self::Llms, self::LlmsFull], true);
    }

    public function label(): string
    {
        return __('seo.files.keys.'.$this->value);
    }
}
