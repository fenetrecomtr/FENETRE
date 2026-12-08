<?php

namespace App\Support\Pwa;

use App\Models\PwaAsset;
use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Parmak izleri: ikon sürümü (içerik adresli ikon URL'leri) ve service worker yapı kimliği.
 * Girdilerden biri değişince değer değişir; böylece tarayıcılar yeni ikonları ve yeni service worker'ı algılar.
 */
final class BuildFingerprint
{
    public function __construct(
        private readonly GeneralSettings $general,
        private readonly PwaSettings $settings,
    ) {}

    /** 12 karakterlik onaltılık ikon sürümü; ikonu etkileyen ayarlar ve kaynak görsellerden türer. */
    public function iconVersion(): string
    {
        $asset = PwaAsset::query()->where('key', PwaAsset::KEY)->first();

        $sources = array_map(
            fn (string $collection): ?string => $this->mediaToken($asset?->getFirstMedia($collection)),
            [PwaAsset::COLLECTION_ICON, PwaAsset::COLLECTION_ICON_MASKABLE],
        );

        return substr(sha1((string) json_encode([
            $this->settings->theme_color,
            $this->settings->icon_background_color,
            $this->settings->background_color,
            $this->settings->monogram_text,
            $this->general->brand_name,
            $sources,
        ])), 0, 12);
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
