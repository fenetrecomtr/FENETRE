<?php

namespace App\Support\Cms;

use App\Filament\Resources\Cms\Media\MediaUploader;
use App\Support\Media\MediaFolders;
use App\Support\Media\MediaMove;
use App\Support\Media\MediaRelocator;
use App\Support\Media\UniqueFileName;
use Illuminate\Contracts\Filesystem\Factory as Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Eski tohum çizimlerini (koyu kapaklar, sabit renkli ve birbirinin aynısı ekranlar, koyu durum renkli sahneler)
 * güncel üreticilerle yeniler. Yalnız içeriği eski tohum çıktısıyla BİREBİR eşleşen dosya değişir (`SeedLegacy::ART`): kullanıcı yüklemesi
 * hiçbir zaman eşleşmez. Rolü bilinen dosya, güncel tohumun adına ve klasörüne taşınır (çakışmada `-1` eki) ve tohum
 * anahtarı yazılır; böylece yeniden tohumlama kopya üretmez. İkinci çalıştırmada değişecek dosya kalmaz.
 */
final class SeedArtRefresh
{
    /**
     * Eski dosya adı (uzantısız) => güncel klasör, ad ve ekran çizimi. Ana sayfa, ERP ve CRM girişleri üç ayrı sahnedir.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const SCREENS = [
        'home-overview' => [MediaFolders::ERP_CRM, 'home-hero', 'overview'],
        'erp-overview' => [MediaFolders::ERP_CRM, 'erp-hero', 'dashboard'],
        'crm-overview' => [MediaFolders::ERP_CRM, 'crm-hero', 'detail'],
        'split-portals' => [MediaFolders::ERP_CRM, 'portals-feature', 'portal'],
        'split-reports' => [MediaFolders::ERP_CRM, 'reports-feature', 'report'],
        'split-erp-sales' => [MediaFolders::ERP_CRM, 'erp-sales-feature', 'table'],
        'split-erp-stock' => [MediaFolders::ERP_CRM, 'erp-stock-feature', 'board'],
        'split-crm-activities' => [MediaFolders::ERP_CRM, 'crm-activities-feature', 'board'],
        'split-crm-portals' => [MediaFolders::ERP_CRM, 'crm-portals-feature', 'portal'],
        'erp-dashboard' => [MediaFolders::ERP_CRM, 'erp-dashboard', 'dashboard'],
        'erp-sales' => [MediaFolders::ERP_CRM, 'erp-sales', 'table'],
        'erp-stock' => [MediaFolders::ERP_CRM, 'erp-stock', 'board'],
        'crm-customers' => [MediaFolders::ERP_CRM, 'crm-customers', 'detail'],
        'crm-activities' => [MediaFolders::ERP_CRM, 'crm-activities', 'board'],
        'general-overview' => [MediaFolders::ERP_CRM, 'general-overview', 'overview'],
        'general-portals' => [MediaFolders::ERP_CRM, 'general-portals', 'portal'],
        'general-reports' => [MediaFolders::ERP_CRM, 'general-reports', 'report'],
    ];

    public function __construct(
        private readonly MediaRelocator $relocator,
        private readonly UniqueFileName $names,
        private readonly Storage $storage,
        private readonly SeedStarterLibrary $library,
    ) {}

    /** @return list<string> Yenilenen (ya da kuru çalıştırmada yenilenecek) dosyalar: `eski yol -> yeni yol`. */
    public function run(bool $apply): array
    {
        $model = (string) config('media-library.media_model', Media::class);
        $changed = [];

        foreach ($model::query()->whereIn('collection_name', MediaUploader::COLLECTIONS)->orderBy('id')->get() as $media) {
            /** @var Media $media */
            $disk = $this->storage->disk($media->disk);
            $path = $media->getPathRelativeToRoot();

            if (strtolower($media->extension) !== 'svg' || ! $disk->exists($path) || ! in_array(sha1((string) $disk->get($path)), SeedLegacy::ART, true)) {
                continue;
            }

            $target = $this->target((string) $media->getCustomProperty('folder'), pathinfo($media->file_name, PATHINFO_FILENAME));

            if ($target === null) {
                continue;
            }

            [$folder, $name, $svg, $width, $height] = $target;

            // Eski bir sahnenin özeti başka bir dosyanın güncel çizimiyle aynı olabilir: zaten güncel dosya iş sayılmaz.
            if ($disk->get($path) === $svg) {
                continue;
            }

            $fileName = $name.'.svg';

            if ($folder !== $media->getCustomProperty('folder') || $fileName !== $media->file_name) {
                $fileName = $this->names->resolve($media->disk, $folder, $fileName, $media->getKey());
            }

            $changed[] = $path.' -> '.$folder.'/'.$fileName;

            if (! $apply) {
                continue;
            }

            if ($folder !== $media->getCustomProperty('folder') || $fileName !== $media->file_name) {
                $this->relocator->apply(new MediaMove($media->getKey(), $media->collection_name, $path, $folder, $fileName, $media->file_name));
                $media->refresh();
            }

            $disk->put($media->getPathRelativeToRoot(), $svg);

            $media->name = pathinfo($media->file_name, PATHINFO_FILENAME);
            $media->size = strlen($svg);
            $media->setCustomProperty('seed_key', $folder.'/'.$name.'.svg')
                ->setCustomProperty('width', $width)
                ->setCustomProperty('height', $height)
                ->save();
        }

        return $changed;
    }

    /**
     * Dosyanın güncel tohum karşılığı: eski adlar yeni klasör ve ada taşınır, güncel adlar yerinde yeniden çizilir.
     *
     * @return array{0: string, 1: string, 2: string, 3: int, 4: int}|null Klasör, ad, SVG, genişlik, yükseklik.
     */
    private function target(string $folder, string $stem): ?array
    {
        $screen = self::SCREENS[$stem] ?? array_values(array_filter(
            self::SCREENS,
            fn (array $definition): bool => $definition[0] === $folder && $definition[1] === $stem,
        ))[0] ?? null;

        if ($screen !== null) {
            [$target, $name, $variant] = $screen;

            return [$target, $name, SeedPlaceholderArt::screen($variant), SeedPlaceholderArt::SCREEN_WIDTH, SeedPlaceholderArt::SCREEN_HEIGHT];
        }

        // Blog kapağı: eski düzen `blog/post-<anahtar>.svg`, güncel düzen `blog/<anahtar>/cover.svg`.
        foreach (array_keys(SeedBlogContent::POSTS) as $index => $key) {
            $slug = str_replace('_', '-', $key);

            if ($stem === 'post-'.$slug || ($stem === 'cover' && $folder === MediaFolders::forPost($slug))) {
                return [MediaFolders::forPost($slug), 'cover', SeedArtScenes::cover($index), SeedArtScenes::WIDTH, SeedArtScenes::HEIGHT];
            }
        }

        $drawing = $this->library->drawing($folder, $stem.'.svg');

        return $drawing === null ? null : [$folder, $stem, ...$drawing];
    }
}
