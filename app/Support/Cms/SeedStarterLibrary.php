<?php

namespace App\Support\Cms;

use App\Support\Lang\Locales;
use App\Support\Media\MediaFolders;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Başlangıç medya kütüphanesi: marka yer tutucuları (logo, uygulama ikonu, paylaşım görseli) ile hizmet, kurumsal,
 * referans ve proje görselleri. Editör gerçek görselleri yükleyene kadar bu çizimler seçilebilir durur; her biri
 * kendi klasöründe, anlamlı adla ve her dilde alternatif metinle eklenir (`lang/{dil}/site_media.php`).
 * Yeniden çalıştırma kopya üretmez (`SeedMedia` tohum anahtarı).
 */
final class SeedStarterLibrary
{
    /**
     * Alternatif metin anahtarı => klasör, dosya adı, koleksiyon, çizim, ölçü.
     *
     * @var array<string, array{folder: string, file: string, collection: string, art: string, size: array{0: int, 1: int}}>
     */
    private const IMAGES = [
        'logo' => ['folder' => MediaFolders::BRAND, 'file' => 'logo-placeholder.svg', 'collection' => 'site-brand', 'art' => 'logo', 'size' => [SeedArtScenes::SQUARE, SeedArtScenes::SQUARE]],
        'share' => ['folder' => MediaFolders::BRAND, 'file' => 'share-default.svg', 'collection' => 'site-brand', 'art' => 'share', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'app_icon' => ['folder' => MediaFolders::ICONS, 'file' => 'app-icon.svg', 'collection' => 'site-brand', 'art' => 'icon', 'size' => [SeedArtScenes::SQUARE, SeedArtScenes::SQUARE]],
        'company' => ['folder' => MediaFolders::CORPORATE, 'file' => 'company-team.svg', 'collection' => 'cms-pages', 'art' => 'company', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'setup' => ['folder' => MediaFolders::SERVICES, 'file' => 'installation.svg', 'collection' => 'cms-catalog', 'art' => 'setup', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'migration' => ['folder' => MediaFolders::SERVICES, 'file' => 'data-migration.svg', 'collection' => 'cms-catalog', 'art' => 'migration', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'training' => ['folder' => MediaFolders::SERVICES, 'file' => 'training.svg', 'collection' => 'cms-catalog', 'art' => 'training', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'support' => ['folder' => MediaFolders::SERVICES, 'file' => 'support.svg', 'collection' => 'cms-catalog', 'art' => 'support', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'reference_retail' => ['folder' => MediaFolders::REFERENCES, 'file' => 'retail.svg', 'collection' => 'cms-pages', 'art' => 'reference-retail', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'reference_manufacturing' => ['folder' => MediaFolders::REFERENCES, 'file' => 'manufacturing.svg', 'collection' => 'cms-pages', 'art' => 'reference-manufacturing', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'reference_services' => ['folder' => MediaFolders::REFERENCES, 'file' => 'services.svg', 'collection' => 'cms-pages', 'art' => 'reference-services', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'project_rollout' => ['folder' => MediaFolders::PROJECTS, 'file' => 'rollout.svg', 'collection' => 'cms-pages', 'art' => 'project-rollout', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'project_data_migration' => ['folder' => MediaFolders::PROJECTS, 'file' => 'data-migration.svg', 'collection' => 'cms-pages', 'art' => 'project-data-migration', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
        'project_integration' => ['folder' => MediaFolders::PROJECTS, 'file' => 'integration.svg', 'collection' => 'cms-pages', 'art' => 'project-integration', 'size' => [SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT]],
    ];

    public function __construct(private readonly SeedMedia $media) {}

    /**
     * Başlangıç görsellerini kütüphaneye ekler (yoksa).
     *
     * @return array<string, Media> Alternatif metin anahtarı => medya kaydı.
     */
    public function seed(): array
    {
        $records = [];

        foreach (self::IMAGES as $key => $image) {
            $records[$key] = $this->media->library(
                $image['file'],
                $this->art($image['art']),
                $image['collection'],
                $this->alt($key),
                $image['size'][0],
                $image['size'][1],
                $image['folder'],
            );
        }

        return $records;
    }

    /** Çizim anahtarına karşılık gelen SVG. */
    private function art(string $art): string
    {
        return match ($art) {
            'logo' => SeedArtScenes::logoMark(),
            'icon' => SeedArtScenes::appIcon(),
            'share' => SeedArtScenes::shareImage(),
            default => SeedArtScenes::illustration($art),
        };
    }

    /**
     * Kütüphanedeki bir tohum dosyasının güncel çizimi (yenileme komutu için); tohum dosyası değilse null.
     *
     * @return array{0: string, 1: int, 2: int}|null SVG, genişlik, yükseklik.
     */
    public function drawing(string $folder, string $file): ?array
    {
        foreach (self::IMAGES as $image) {
            if ($image['folder'] === $folder && $image['file'] === $file) {
                return [$this->art($image['art']), $image['size'][0], $image['size'][1]];
            }
        }

        return null;
    }

    /**
     * Her desteklenen dilde alternatif metin.
     *
     * @return array<string, string>
     */
    private function alt(string $key): array
    {
        $alt = [];

        foreach (Locales::codes() as $locale) {
            $alt[$locale] = (string) trans('site_media.alt.'.$key, [], $locale);
        }

        return $alt;
    }
}
