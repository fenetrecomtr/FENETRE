<?php

namespace App\Site\Rendering\Sections\Marketing\Support;

use App\Support\Media\MediaFolders;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Blok verisindeki medya kütüphanesi kimliklerini görsel bilgisine çevirir (adres, alternatif metin, boyut).
 *
 * Kayıtlar tek sorguyla toplu çözülür (logo bulutunda logo başına sorgu yok). Boyut, yükleme anında kayda
 * yazılan `width/height` özelliğidir; görünümler bunu `<img width height>` olarak basarak yerleşim kaymasını önler.
 * Yalnız genel site kütüphanesinin koleksiyonları çözülür (özel diskteki destek ekleri için adres üretilmez).
 * Kütüphanede olmayan ya da görsel olmayan kayıt sessizce atlanır; bileşenler kendi yedeğini çizer.
 */
final class BlockMedia
{
    /**
     * @param  iterable<mixed>  $ids  Medya kimlikleri (sayısal olmayanlar yok sayılır).
     * @param  string  $locale  Alternatif metnin dili (kütüphanede dil başına saklanır).
     * @return array<int, array{src: string, alt: string, width: ?int, height: ?int}> Kimlik => görsel.
     */
    public function many(iterable $ids, string $locale): array
    {
        $wanted = [];

        foreach ($ids as $id) {
            if (is_numeric($id) && (int) $id > 0) {
                $wanted[(int) $id] = (int) $id;
            }
        }

        if ($wanted === []) {
            return [];
        }

        $images = [];

        foreach (Media::query()->whereIn('id', $wanted)->whereIn('collection_name', MediaFolders::siteCollections())->get() as $media) {
            if (! str_starts_with((string) $media->mime_type, 'image/')) {
                continue;
            }

            $alt = $media->getCustomProperty('alt');
            $width = $media->getCustomProperty('width');
            $height = $media->getCustomProperty('height');

            $images[(int) $media->getKey()] = [
                'src' => $media->getUrl(),
                'alt' => trim((string) (is_array($alt) ? ($alt[$locale] ?? '') : $alt)),
                'width' => is_numeric($width) && $width > 0 ? (int) $width : null,
                'height' => is_numeric($height) && $height > 0 ? (int) $height : null,
            ];
        }

        return $images;
    }

    /**
     * Tek görsel; kimlik boşsa ya da çözülemezse null.
     *
     * @return array{src: string, alt: string, width: ?int, height: ?int}|null
     */
    public function one(mixed $id, string $locale): ?array
    {
        return $this->many([$id], $locale)[(int) $id] ?? null;
    }
}
