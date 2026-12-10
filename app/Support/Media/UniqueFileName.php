<?php

namespace App\Support\Media;

use Illuminate\Contracts\Filesystem\Factory as Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Çakışma kuralı: aynı klasörde aynı ada sahip dosya yüklenirse mevcut dosya EZİLMEZ; ad sonuna sıra eki gelir
 * (`logo.webp` -> `logo-1.webp` -> `logo-2.webp`). Panel yükleyicisi, medya kütüphanesi ve tohum yazıcısı bu tek
 * sınıfı kullanır.
 *
 *  - Ek, uzantıdan ÖNCE ve yalnız çakışmada, boş ilk sayıyla verilir.
 *  - Çakışma "tam dosya adı + klasör" bazlıdır: `logo.webp` ile `logo.svg` birbirini ezmediği için bir arada durur.
 *  - Karşılaştırma büyük/küçük harfe duyarsızdır; ad önce `FileNamer` ile temizlenir.
 *  - "Dolu" ad hem diskteki dosyalardan hem aynı klasördeki kayıtlardan bulunur (dosyası silinmiş kayıt adı serbest bırakmaz).
 */
final class UniqueFileName
{
    public function __construct(private readonly Storage $storage) {}

    /**
     * Klasörde boş olan ilk dosya adını döndürür.
     *
     * @param  int|null  $ignoreMediaId  Adı çözülen kaydın kendisi (taşıma sırasında kendi adıyla çakışmasın).
     * @param  list<string>  $reserved  Aynı işlem içinde ayrılmış ama henüz yazılmamış adlar (kuru çalıştırma planı).
     */
    public function resolve(string $disk, string $folder, string $fileName, ?int $ignoreMediaId = null, array $reserved = []): string
    {
        $clean = FileNamer::clean($fileName);
        $taken = $this->taken($disk, $folder, $ignoreMediaId, $reserved);

        if (! isset($taken[strtolower($clean)])) {
            return $clean;
        }

        $stem = FileNamer::stem($clean);
        $extension = FileNamer::extension($clean);

        for ($number = 1; ; $number++) {
            $candidate = $stem.'-'.$number.($extension === '' ? '' : '.'.$extension);

            if (! isset($taken[strtolower($candidate)])) {
                return $candidate;
            }
        }
    }

    /**
     * Klasörde dolu ad kümesi (küçük harfli ad => true).
     *
     * @param  list<string>  $reserved
     * @return array<string, true>
     */
    private function taken(string $disk, string $folder, ?int $ignoreMediaId, array $reserved): array
    {
        $names = array_map('basename', $this->storage->disk($disk)->files(MediaFolders::directory($folder)));

        $model = (string) config('media-library.media_model', Media::class);

        // Taşınan kaydın kendi dosyası (aynı klasördeyse) dolu sayılmaz; aksi halde kendi adıyla çakışıp gereksiz ek alır.
        if ($ignoreMediaId !== null) {
            $own = $model::query()->find($ignoreMediaId);

            if ($own !== null && $own->getCustomProperty('folder') === $folder) {
                $names = array_filter($names, fn (string $name): bool => strcasecmp($name, $own->file_name) !== 0);
            }
        }

        $recorded = $model::query()
            ->where('disk', $disk)
            ->where('custom_properties->folder', $folder)
            ->when($ignoreMediaId !== null, fn ($query) => $query->whereKeyNot($ignoreMediaId))
            ->pluck('file_name')
            ->all();

        return array_fill_keys(array_map('strtolower', [...$names, ...$recorded, ...$reserved]), true);
    }
}
