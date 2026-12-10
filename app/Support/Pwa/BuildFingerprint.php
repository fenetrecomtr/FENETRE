<?php

namespace App\Support\Pwa;

use App\Models\PwaAsset;
use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Parmak izleri: ikon sürümü (içerik adresli ikon URL'leri) ve service worker yapı kimliği.
 * Girdilerden biri değişince değer değişir; böylece tarayıcılar yeni ikonları ve yeni service worker'ı algılar.
 */
final class BuildFingerprint
{
    /** Kaynak belirteçlerinin önbellek ömrü (saniye); yalnız depo temizliği içindir, geçerlilik sayaçtan gelir. */
    private const SOURCE_TTL = 86400;

    /** Bu örnek ömrü (istek) boyunca hesaplanmış ikon sürümü: kaynak görsel sorguları sayfa başına tekrarlanmaz. */
    private ?string $iconVersion = null;

    public function __construct(
        private readonly GeneralSettings $general,
        private readonly PwaSettings $settings,
    ) {}

    /** 12 karakterlik onaltılık ikon sürümü; ikonu etkileyen ayarlar ve kaynak görsellerden türer. */
    public function iconVersion(): string
    {
        return $this->iconVersion ??= $this->computeIconVersion();
    }

    private function computeIconVersion(): string
    {
        $sources = $this->sourceTokens();

        return substr(sha1((string) json_encode([
            $this->settings->theme_color,
            $this->settings->icon_background_color,
            $this->settings->background_color,
            $this->settings->monogram_text,
            $this->general->brand_name,
            $sources,
        ])), 0, 12);
    }

    /**
     * Kaynak görsel belirteçleri (ikon, maskeli ikon). Veritabanı sorguları (`pwa_assets` + `media`) her istekte, sayfa önbelleği
     * isabetinde bile çalışmasın diye `SeoEpoch` sayacıyla anahtarlı önbelleğe alınır; ikon kaynağı değişince sayaç artar
     * (`BumpSeoEpochOnPwaMediaChange`).
     *
     * @return list<string|null>
     */
    private function sourceTokens(): array
    {
        return Cache::remember('pwa:icon-sources:'.SeoEpoch::current(), self::SOURCE_TTL, function (): array {
            $asset = PwaAsset::query()->where('key', PwaAsset::KEY)->first();

            return array_map(
                fn (string $collection): ?string => $this->mediaToken($asset?->getFirstMedia($collection)),
                [PwaAsset::COLLECTION_ICON, PwaAsset::COLLECTION_ICON_MASKABLE],
            );
        });
    }

    /** Service worker yapı kimliği: derlenmiş varlıklar + PWA ayarları + ikon sürümü. */
    public function buildId(): string
    {
        $manifest = public_path('build/manifest.json');

        return substr(sha1(implode('|', [
            is_file($manifest) ? (string) md5_file($manifest) : 'no-build',
            (string) json_encode($this->settings->toArray()),
            $this->general->site_name,
            $this->iconVersion(),
        ])), 0, 16);
    }

    private function mediaToken(?Media $media): ?string
    {
        return $media === null ? null : $media->uuid.':'.$media->updated_at?->getTimestamp();
    }
}
