<?php

namespace App\Support\Media;

use App\Filament\Resources\Cms\Media\MediaUploader;
use Illuminate\Contracts\Filesystem\Factory as Storage;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Mevcut site medyasını yeni klasör düzenine taşır (`site:media-relayout` komutunun çekirdeği).
 *
 * Plan ile uygulama ayrıdır: `plan()` hiçbir şeyi değiştirmez (kuru çalıştırma), `apply()` tek adımı uygular.
 * Taşıma yıkıcı değildir: dosya silinmez, yeni yere taşınır ve kayıt güncellenir; ad çakışmasında `UniqueFileName`
 * sıra eki verir. Zaten düzende olan kayıt planda yer almaz, bu yüzden komut tekrar çalıştırılabilir.
 */
final class MediaRelocator
{
    public function __construct(
        private readonly UniqueFileName $names,
        private readonly Storage $storage,
    ) {}

    /**
     * Taşınması gereken kayıtlar. Klasörü atanmış kaydın klasörü korunur; atanmamışsa koleksiyonunkine gidilir.
     *
     * @return list<MediaMove>
     */
    public function plan(): array
    {
        $model = (string) config('media-library.media_model', Media::class);
        $moves = [];
        $reserved = [];

        foreach ($model::query()->whereIn('collection_name', MediaUploader::COLLECTIONS)->orderBy('id')->cursor() as $media) {
            /** @var Media $media */
            $folder = $this->folderOf($media);

            if ($folder === null || $this->isSettled($media, $folder)) {
                continue;
            }

            $name = $this->names->resolve($media->disk, $folder, $media->file_name, $media->getKey(), $reserved[$media->disk.'|'.$folder] ?? []);
            $reserved[$media->disk.'|'.$folder][] = $name;

            $moves[] = new MediaMove($media->getKey(), $media->collection_name, $media->getPathRelativeToRoot(), $folder, $name, $media->file_name);
        }

        return $moves;
    }

    /**
     * Tek taşımayı uygular: dosyalar (özgün + üretilmiş türevler) yeni yere taşınır, kayıt güncellenir; hata olursa
     * taşınanlar geri alınır ve istisna fırlatılır.
     *
     * @throws RuntimeException Kayıt bulunamazsa ya da taşıma başarısız olursa.
     */
    public function apply(MediaMove $move): void
    {
        $model = (string) config('media-library.media_model', Media::class);
        /** @var Media|null $media */
        $media = $model::query()->find($move->mediaId);

        if ($media === null) {
            throw new RuntimeException('Medya kaydı bulunamadı: '.$move->mediaId);
        }

        $disk = $this->storage->disk($media->disk);
        $before = $this->paths($media);
        $legacyDirectory = dirname($media->getPathRelativeToRoot());

        $media->setCustomProperty('folder', $move->toFolder);
        $media->file_name = $move->toFileName;
        $after = $this->paths($media);

        $moved = [];

        try {
            foreach ($before as $index => $from) {
                if ($from !== $after[$index] && $disk->exists($from)) {
                    $disk->move($from, $after[$index]);
                    $moved[$from] = $after[$index];
                }
            }

            DB::transaction(fn () => $media->saveQuietly());
        } catch (Throwable $error) {
            foreach ($moved as $from => $to) {
                $disk->move($to, $from);
            }

            throw new RuntimeException('Medya taşınamadı: '.$move->mediaId, 0, $error);
        }

        $this->removeIfEmpty($media->disk, $legacyDirectory, $move->toFolder);
    }

    /** Kaydın hedef klasörü: atanmış geçerli klasör, yoksa koleksiyon varsayılanı. */
    private function folderOf(Media $media): ?string
    {
        $folder = $media->getCustomProperty('folder');

        return is_string($folder) && MediaFolders::isValid($folder)
            ? $folder
            : MediaFolders::forCollection($media->collection_name);
    }

    /** Kayıt zaten düzende mi: klasörü atanmış ve adı temiz mi? */
    private function isSettled(Media $media, string $folder): bool
    {
        return $media->getCustomProperty('folder') === $folder
            && FileNamer::clean($media->file_name) === $media->file_name;
    }

    /**
     * Özgün dosya ve üretilmiş türevlerin disk yolları (sıra sabit; taşıma öncesi/sonrası eşleşir).
     *
     * @return list<string>
     */
    private function paths(Media $media): array
    {
        $paths = [$media->getPathRelativeToRoot()];

        foreach (array_keys((array) $media->generated_conversions) as $conversion) {
            $paths[] = $media->getPathRelativeToRoot((string) $conversion);
        }

        return $paths;
    }

    /** Eski kimlik klasörü boşaldıysa kaldırır (hedef klasöre dokunmaz). */
    private function removeIfEmpty(string $disk, string $directory, string $targetFolder): void
    {
        $storage = $this->storage->disk($disk);

        if ($directory !== MediaFolders::directory($targetFolder) && $storage->exists($directory) && $storage->allFiles($directory) === []) {
            $storage->deleteDirectory($directory);
        }
    }
}
